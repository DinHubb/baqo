<?php

namespace App\Services;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\AuditEvent;
use App\Exceptions\InvalidStatusChange;
use App\Models\Application;
use App\Models\Extra;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApplicationService
{
    /**
     * Register a new application; the author is null when it comes from the site.
     *
     * @param  array<string, mixed>  $data  Validated application fields
     * @param  array<int, int>  $extraIds
     */
    public function create(array $data, array $extraIds, ApplicationSource $source, ?User $author = null): Application
    {
        return DB::transaction(function () use ($data, $extraIds, $source, $author): Application {
            $application = new Application($data);
            $application->status = ApplicationStatus::New;
            $application->source = $source;
            $application->created_by_id = $author?->id;

            $this->saveWithPrices($application, $extraIds);
            $application->statusChanges()->create(['status' => $application->status, 'user_id' => $author?->id]);

            return $application;
        });
    }

    /**
     * Update the details; prices already agreed do not follow later catalogue changes.
     *
     * @param  array<string, mixed>  $data  Validated application fields
     * @param  array<int, int>  $extraIds
     */
    public function update(Application $application, array $data, array $extraIds): Application
    {
        return DB::transaction(function () use ($application, $data, $extraIds): Application {
            $this->saveWithPrices($application->fill($data), $extraIds);

            return $application;
        });
    }

    /**
     * Move the application to the given stage or cancel it.
     *
     * The row is locked and re-read, so a double click or two operators cannot skip a stage.
     *
     * @throws InvalidStatusChange
     */
    public function changeStatus(Application $application, ApplicationStatus $status, User $author, ?string $cancelReason = null): Application
    {
        return DB::transaction(function () use ($application, $status, $author, $cancelReason): Application {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $previous = $locked->status;

            if (! $previous->canChangeTo($status)) {
                throw InvalidStatusChange::between($previous, $status);
            }

            $locked->status = $status;
            $locked->cancel_reason = $status === ApplicationStatus::Cancelled ? $cancelReason : null;
            $locked->save();
            $locked->statusChanges()->create(['status' => $status, 'user_id' => $author->id]);

            $this->logStatusChange($locked, $previous, $author);

            return $locked;
        });
    }

    /**
     * Roll back a mistaken move by one stage. The mistaken stage leaves the family's
     * timeline, earlier times stay as they were, and the audit log keeps both moves.
     *
     * @throws InvalidStatusChange
     */
    public function revertStatus(Application $application, ApplicationStatus $status, User $author): Application
    {
        return DB::transaction(function () use ($application, $status, $author): Application {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $mistaken = $locked->status;

            if ($mistaken->previous() !== $status) {
                throw InvalidStatusChange::between($mistaken, $status);
            }

            $locked->status = $status;
            $locked->save();
            $locked->statusChanges()->where('status', $mistaken)->delete();

            $this->logStatusChange($locked, $mistaken, $author);

            return $locked;
        });
    }

    private function logStatusChange(Application $application, ApplicationStatus $previous, User $author): void
    {
        activity()
            ->performedOn($application)
            ->causedBy($author)
            ->event(AuditEvent::StatusChanged->value)
            ->withChanges([
                'old' => ['status' => $previous->value],
                'attributes' => array_filter(['status' => $application->status->value, 'cancel_reason' => $application->cancel_reason]),
            ])
            ->log(AuditEvent::StatusChanged->value);
    }

    /**
     * Save the application with its extras and total. Extras covered by the package are free and not stored.
     *
     * @param  array<int, int>  $extraIds
     */
    private function saveWithPrices(Application $application, array $extraIds): void
    {
        $package = Package::query()->with('includedExtras')->findOrFail($application->package_id);

        if ($application->isDirty('package_id')) {
            $application->package_price = $package->price;
        }

        $agreedPrices = $application->exists
            ? $application->extras()->get()->mapWithKeys(fn (Extra $extra): array => [$extra->id => (int) $extra->getRelationValue('pivot')->price])
            : collect();

        $prices = Extra::query()
            ->whereKey($extraIds)
            ->whereKeyNot($package->includedExtras->modelKeys())
            ->get()
            ->mapWithKeys(fn (Extra $extra): array => [$extra->id => $agreedPrices->get($extra->id, $extra->price)]);

        $application->total = $application->package_price + (int) $prices->sum();
        $application->save();
        $application->extras()->sync($prices->map(fn (int $price): array => ['price' => $price])->all());
        $application->unsetRelations();
    }
}
