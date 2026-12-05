<?php

return [

    'accepted' => 'يجب قبول :attribute.',
    'active_url' => ':attribute ليس رابطاً صحيحاً.',
    'after' => 'يجب أن يكون :attribute تاريخاً بعد :date.',
    'alpha' => 'يجب أن يحتوي :attribute على أحرف فقط.',
    'alpha_dash' => 'يجب أن يحتوي :attribute على أحرف وأرقام وشرطات فقط.',
    'alpha_num' => 'يجب أن يحتوي :attribute على أحرف وأرقام فقط.',
    'array' => 'يجب أن يكون :attribute مصفوفة.',
    'before' => 'يجب أن يكون :attribute تاريخاً قبل :date.',
    'between' => [
        'array' => 'يجب أن يحتوي :attribute بين :min و :max عنصراً.',
        'file' => 'يجب أن يكون حجم :attribute بين :min و :max كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و :max.',
        'string' => 'يجب أن يكون طول :attribute بين :min و :max حرفاً.',
    ],
    'boolean' => 'يجب أن تكون قيمة :attribute صح أو خطأ.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'date' => ':attribute ليس تاريخاً صحيحاً.',
    'different' => 'يجب أن يكون :attribute مختلفاً عن :other.',
    'digits' => 'يجب أن يتكوّن :attribute من :digits رقماً.',
    'digits_between' => 'يجب أن يتكوّن :attribute بين :min و :max رقماً.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صحيحاً.',
    'ends_with' => 'يجب أن ينتهي :attribute بأحد التالي: :values.',
    'enum' => 'القيمة المختارة لـ :attribute غير صحيحة.',
    'exists' => 'القيمة المختارة لـ :attribute غير موجودة.',
    'file' => 'يجب أن يكون :attribute ملفاً.',
    'filled' => 'حقل :attribute مطلوب.',
    'gt' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value.',
        'string' => 'يجب أن يكون طول :attribute أكبر من :value حرفاً.',
    ],
    'gte' => [
        'numeric' => 'يجب أن تكون قيمة :attribute :value أو أكبر.',
        'string' => 'يجب ألّا يقل طول :attribute عن :value حرفاً.',
    ],
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => 'القيمة المختارة لـ :attribute غير صحيحة.',
    'integer' => 'يجب أن يكون :attribute عدداً صحيحاً.',
    'lt' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أصغر من :value.',
        'string' => 'يجب أن يكون طول :attribute أقل من :value حرفاً.',
    ],
    'lte' => [
        'numeric' => 'يجب أن تكون قيمة :attribute :value أو أقل.',
        'string' => 'يجب ألّا يزيد طول :attribute عن :value حرفاً.',
    ],
    'max' => [
        'array' => 'يجب ألّا يحتوي :attribute على أكثر من :max عنصراً.',
        'file' => 'يجب ألّا يزيد حجم :attribute عن :max كيلوبايت.',
        'numeric' => 'يجب ألّا تزيد قيمة :attribute عن :max.',
        'string' => 'يجب ألّا يزيد طول :attribute عن :max حرفاً.',
    ],
    'min' => [
        'array' => 'يجب أن يحتوي :attribute على :min عنصراً على الأقل.',
        'file' => 'يجب ألّا يقل حجم :attribute عن :min كيلوبايت.',
        'numeric' => 'يجب ألّا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألّا يقل طول :attribute عن :min حرفاً.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'present' => 'يجب إرسال حقل :attribute.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_with' => 'حقل :attribute مطلوب عند وجود :values.',
    'same' => 'يجب أن يتطابق :attribute مع :other.',
    'size' => [
        'array' => 'يجب أن يحتوي :attribute على :size عنصراً.',
        'file' => 'يجب أن يكون حجم :attribute :size كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute :size.',
        'string' => 'يجب أن يكون طول :attribute :size حرفاً.',
    ],
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',
    'url' => 'صيغة :attribute غير صحيحة.',

    'custom' => [
        'customer_phone' => [
            'regex' => 'يرجى إدخال رقم موبايل سوري صحيح (مثال: 0912345678).',
        ],
        'customer_alt_phone' => [
            'regex' => 'يرجى إدخال رقم موبايل سوري صحيح (مثال: 0912345678).',
        ],
    ],

    'attributes' => [],

];
