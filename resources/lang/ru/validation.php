<?php

return [

    'after' => 'Значение поля «:attribute» должно быть позже, чем «:date».',
    'array' => 'Поле «:attribute» должно быть списком.',
    'before_or_equal' => 'Значение поля «:attribute» должно быть не позже :date.',
    'between' => [
        'array' => 'В поле «:attribute» должно быть от :min до :max элементов.',
        'file' => 'Размер файла «:attribute» должен быть от :min до :max КБ.',
        'numeric' => 'Значение поля «:attribute» должно быть от :min до :max.',
        'string' => 'Длина поля «:attribute» должна быть от :min до :max символов.',
    ],
    'boolean' => 'Поле «:attribute» должно быть «да» или «нет».',
    'confirmed' => 'Поле «:attribute» не совпадает с подтверждением.',
    'current_password' => 'Неверный пароль.',
    'date' => 'В поле «:attribute» должна быть дата.',
    'date_format' => 'Поле «:attribute» должно быть в формате :format.',
    'distinct' => 'В поле «:attribute» есть повторы.',
    'email' => 'Введите корректный email.',
    'enum' => 'Выбрано неверное значение поля «:attribute».',
    'exists' => 'Выбрано неверное значение поля «:attribute».',
    'in' => 'Выбрано неверное значение поля «:attribute».',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'max' => [
        'array' => 'В поле «:attribute» должно быть не больше :max элементов.',
        'file' => 'Размер файла «:attribute» должен быть не больше :max КБ.',
        'numeric' => 'Значение поля «:attribute» должно быть не больше :max.',
        'string' => 'Длина поля «:attribute» должна быть не больше :max символов.',
    ],
    'min' => [
        'array' => 'В поле «:attribute» должно быть не меньше :min элементов.',
        'file' => 'Размер файла «:attribute» должен быть не меньше :min КБ.',
        'numeric' => 'Значение поля «:attribute» должно быть не меньше :min.',
        'string' => 'Длина поля «:attribute» должна быть не меньше :min символов.',
    ],
    'numeric' => 'Поле «:attribute» должно быть числом.',
    'password' => [
        'letters' => 'Поле «:attribute» должно содержать хотя бы одну букву.',
        'mixed' => 'Поле «:attribute» должно содержать хотя бы одну заглавную и одну строчную букву.',
        'numbers' => 'Поле «:attribute» должно содержать хотя бы одну цифру.',
        'symbols' => 'Поле «:attribute» должно содержать хотя бы один специальный символ.',
        'uncompromised' => 'Этот пароль найден в утечках данных. Выберите другой.',
    ],
    'regex' => 'Поле «:attribute» заполнено в неверном формате.',
    'required' => 'Заполните поле «:attribute».',
    'required_if' => 'Заполните поле «:attribute».',
    'required_with' => 'Заполните поле «:attribute».',
    'string' => 'Поле «:attribute» должно быть текстом.',
    'unique' => 'Такое значение поля «:attribute» уже занято.',

    'custom' => [
        'email' => [
            'unique' => 'Этот email уже занят.',
        ],
    ],

    'attributes' => [
        'asr' => 'Аср',
        'cancel_reason' => 'причина отмены',
        'code' => 'код',
        'current_password' => 'текущий пароль',
        'email' => 'email',
        'name' => 'имя',
        'password' => 'пароль',
        'password_confirmation' => 'подтверждение пароля',
        'phone' => 'телефон',
        'recovery_code' => 'код восстановления',
        'role' => 'роль',
        'status' => 'статус',
        'zuhr' => 'Пешин',
    ],

];
