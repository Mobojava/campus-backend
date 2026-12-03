@if ($rows === [])
    <p class="rounded-xl border border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
        برای محاسبهٔ رده‌بندی، دست‌کم یک بازی پایان‌یافته لازم است. تیم‌های تأییدشده پس از ساخت برنامه اینجا نمایش داده می‌شوند.
    </p>
@else
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
            <thead class="bg-gray-50 dark:bg-gray-950/60">
                <tr class="text-xs text-gray-500 dark:text-gray-400">
                    <th class="px-3 py-3 text-right font-semibold">رتبه</th>
                    <th class="px-3 py-3 text-right font-semibold">تیم</th>
                    <th class="px-3 py-3 text-center font-semibold">بازی</th>
                    <th class="px-3 py-3 text-center font-semibold">برد</th>
                    <th class="px-3 py-3 text-center font-semibold">مساوی</th>
                    <th class="px-3 py-3 text-center font-semibold">باخت</th>
                    <th class="px-3 py-3 text-center font-semibold">زده</th>
                    <th class="px-3 py-3 text-center font-semibold">خورده</th>
                    <th class="px-3 py-3 text-center font-semibold">تفاضل</th>
                    <th class="px-3 py-3 text-center font-semibold">امتیاز</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($rows as $row)
                    <tr @class(['bg-primary-50/60 dark:bg-primary-950/20' => $row['rank'] === 1])>
                        <td class="px-3 py-2 font-bold text-gray-900 dark:text-white">{{ $row['rank'] }}</td>
                        <td class="px-3 py-2 font-semibold text-gray-900 dark:text-white">{{ $row['team_name'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['played'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['won'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['drawn'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['lost'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['scored'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $row['conceded'] }}</td>
                        <td class="px-3 py-2 text-center" dir="ltr">{{ $row['difference'] > 0 ? '+' : '' }}{{ $row['difference'] }}</td>
                        <td class="px-3 py-2 text-center font-bold text-primary-700 dark:text-primary-300">{{ $row['points'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
        معیارهای مساوی‌شدن به ترتیب: امتیاز، تفاضل، گل/امتیاز زده، سپس نام تیم.
    </p>
@endif
