<?php

$defaults = [
    'name' => 'Bệnh viện MediCore - ĐH Thủ Dầu Một',
    'address' => '06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương',
    'hotline' => '1900 6868',
    'latitude' => 10.9805,
    'longitude' => 106.6745,
    'checkin_radius_meters' => 500,
    // Tạm thời tắt kiểm tra bán kính vị trí GPS (có thể bật/tắt trực tiếp trên Web Admin)
    'enforce_location_check' => false,
    // Giờ hành chính & ngưỡng đi muộn chuẩn (có thể chỉnh trên Web Admin)
    'work_start' => '08:00',
    'work_end' => '17:00',
    'late_grace_minutes' => 15,
];

$overridePath = dirname(__DIR__) . '/storage/app/hospital_settings.json';
if (is_file($overridePath)) {
    $raw = @file_get_contents($overridePath);
    $parsed = $raw ? json_decode($raw, true) : null;
    if (is_array($parsed)) {
        return array_merge($defaults, $parsed);
    }
}

return $defaults;
