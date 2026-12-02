<?php
$role = $roleCode ?? 'farmer';
$locText = $locationText ?? 'Isulan, Sultan Kudarat';

$cardClass = match ($role) {
    'supplier'  => 'wx-card-blue',
    'ag_worker' => 'wx-card-amber',
    default     => '',
};
$panelClass = match ($role) {
    'supplier'  => 'wx-info-panel-blue',
    'ag_worker' => 'wx-info-panel-amber',
    default     => '',
};
$defaultAdvisory = match ($role) {
    'supplier'  => 'Checking live Open-Meteo road & pickup weather for Isulan, Sultan Kudarat...',
    'ag_worker' => 'Loading barangay agrometeorological conditions for field extension visits...',
    'lgu_admin' => 'Loading municipal Open-Meteo weather telemetry for harvest & spoilage monitoring...',
    default     => 'Loading live Open-Meteo farm weather for harvest & livestock scheduling...',
};
?>
<div class="weather-bar" data-weather-widget data-location="<?= esc($locText) ?>" data-role="<?= esc($role) ?>">
  <div class="wx-card <?= esc($cardClass) ?>">
    <div class="wx-anim-container">
      <div class="wx-cloud wx-front"><span class="wx-left-front"></span><span class="wx-right-front"></span></div>
      <span class="wx-sun wx-sunshine"></span>
      <span class="wx-sun"></span>
      <div class="wx-cloud wx-back"><span class="wx-left-back"></span><span class="wx-right-back"></span></div>
    </div>
    <div class="wx-card-header">
      <span data-wx-loc><?= esc($locText) ?></span>
      <span data-live-date></span>
    </div>
    <span class="wx-temp" data-wx-temp><?= $role === 'farmer' ? '31' : '30' ?>&deg;</span>
    <div class="wx-temp-scale"><span data-wx-cond>Celsius</span></div>
  </div>
  <div class="wx-info-panel <?= esc($panelClass) ?>">
    <div>
      <div class="wx-panel-top">
        <div class="wx-live-badge" data-wx-badge>&#9899; DETECTING DEVICE LOCATION...</div>
        <button type="button" class="wx-gps-btn" data-wx-gps-btn title="Update weather from current device GPS location">&#128205; Device GPS</button>
      </div>
      <div class="wx-clock" data-live-clock></div>
      <div class="wx-advisory" data-wx-advisory><?= esc($defaultAdvisory) ?></div>
    </div>
    <div>
      <div class="wx-stats">
        <div class="wx-stat"><span>Humidity</span><strong data-wx-humidity><?= $role === 'farmer' ? '72%' : '68%' ?></strong></div>
        <div class="wx-stat"><span>Rain Risk</span><strong data-wx-rain><?= $role === 'farmer' ? '15%' : '10%' ?></strong></div>
        <div class="wx-stat"><span>Heat Index</span><strong data-wx-heat><?= $role === 'farmer' ? '35°C' : '34°C' ?></strong></div>
        <div class="wx-stat"><span>Wind</span><strong data-wx-wind><?= $role === 'farmer' ? '12 km/h ENE' : '14 km/h E' ?></strong></div>
      </div>
      <div class="wx-forecast-strip" data-wx-forecast></div>
    </div>
  </div>
</div>
