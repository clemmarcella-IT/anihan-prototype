<?php
$labels = order_step_labels();
$stepCount = count($labels);
$currentStep = max(1, min($stepCount, (int) ($order['current_step'] ?? 1)));
$pct = (($currentStep - 1) / max(1, $stepCount - 1)) * 100;
?>
<div class="stepper">
  <div class="stepper-bar">
    <div class="stepper-fill" style="width:<?= $pct ?>%"></div>
  </div>
  <div class="stepper-steps">
    <?php foreach ($labels as $idx => $lbl):
      $sn = $idx + 1;
      $done = $currentStep > $sn || ($order['order_status'] === 'completed' && $sn === $stepCount);
      $curr = ($currentStep === $sn && $order['order_status'] !== 'completed');
    ?>
      <div class="step-item <?= $done ? 'done' : ($curr ? 'current' : '') ?>">
        <div class="step-dot"><?= $done ? '&#10003;' : $sn ?></div>
        <div class="step-lbl"><?= esc($lbl) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
