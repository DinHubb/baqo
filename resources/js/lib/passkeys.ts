/** Russian texts for the errors the passkeys package reports in English. */
const messages: Record<string, string> = {
    'Passkeys are not supported in this browser.':
        'Этот браузер не поддерживает ключи доступа.',
    'The passkey operation was cancelled.': 'Действие отменено.',
    'This device is already registered as a passkey.':
        'Это устройство уже добавлено как ключ доступа.',
    'An unknown error occurred.': 'Произошла неизвестная ошибка.',
};

/** Messages from our server are already in Russian and pass through as is. */
export function passkeyErrorMessage(message: string): string {
    if (message.startsWith("Passkeys can't be used on")) {
        return 'Ключи доступа не работают на этом домене.';
    }

    if (message.startsWith('Request failed with status')) {
        return 'Не удалось выполнить запрос. Попробуйте ещё раз.';
    }

    return messages[message] ?? message;
}
