<?php

return [

    'column_manager' => [

        'position' => 'جایگاه :position از :count.',
        'position_in_group' => 'جایگاه :position از :count در :group.',
        'reordered' => ':column به جایگاه :position از :count منتقل شد.',
        'reordered_deferred' => ':column به جایگاه :position از :count منتقل شد. برای ذخیرهٔ تغییرات، دکمهٔ «اعمال ستون‌ها» را بزنید.',
        'reordered_in_group' => ':column به جایگاه :position از :count در :group منتقل شد.',
        'reordered_in_group_deferred' => ':column به جایگاه :position از :count در :group منتقل شد. برای ذخیرهٔ تغییرات، دکمهٔ «اعمال ستون‌ها» را بزنید.',

        'actions' => [

            'move_up' => [
                'label' => 'بالا بردن :column',
            ],

            'move_down' => [
                'label' => 'پایین بردن :column',
            ],

            'reorder' => [
                'label' => 'بازچینش ستون',
            ],

        ],

    ],

    'columns' => [

        'editable' => [
            'saving' => 'در حال ذخیرهٔ تغییر...',
            'saved' => 'تغییر ذخیره شد.',
            'failure' => 'ذخیرهٔ تغییر تأیید نشد. پیش از تلاش دوباره، صفحه را بازخوانی کنید.',
            'unavailable' => 'این مورد دیگر قابل ویرایش نیست.',
        ],

        'icon' => [

            'boolean' => [
                'true' => 'بله',
                'false' => 'خیر',
            ],

        ],

    ],

    'actions' => [

        'reorder_record' => [
            'label' => 'بازچینش مورد :key',
        ],

        'move_record_up' => [
            'label' => 'بالا بردن :label',
        ],

        'move_record_down' => [
            'label' => 'پایین بردن :label',
        ],

        'toggle_record_content' => [
            'label' => 'باز/بستن مورد :key',
        ],

    ],

    'loading' => 'در حال بارگذاری...',

    'reordering' => [
        'position' => ':label، جایگاه :position از :count.',
        'moved' => ':label به جایگاه :position از :count منتقل شد.',
    ],

    'result_count' => '{0} بدون نتیجه|{1} :count نتیجه|[2,*] :count نتیجه',

];
