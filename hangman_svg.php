<?php
// Included by index.php. Uses $wrong, $status, $maxWrong from parent scope.
// Body parts appear in order: head(1), body(2), left arm(3), right arm(4), left leg(5), right leg(6).

$show = [
    'head'      => $wrong >= 1,
    'body'      => $wrong >= 2,
    'left_arm'  => $wrong >= 3,
    'right_arm' => $wrong >= 4,
    'left_leg'  => $wrong >= 5,
    'right_leg' => $wrong >= 6,
];

$opacity  = fn(bool $v): string => $v ? '1' : '0';
$lostAttr = $status === 'lost' ? ' class="svg-lost"' : '';
?>
<svg<?= $lostAttr ?> viewBox="0 0 220 260" xmlns="http://www.w3.org/2000/svg"
     aria-label="Hangman diagram, <?= $wrong ?> of <?= $maxWrong ?> wrong guesses">

    <defs>
        <filter id="chalk" x="-5%" y="-5%" width="110%" height="110%">
            <feTurbulence type="fractalNoise" baseFrequency="0.65" numOctaves="3" result="noise"/>
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="1.5" xChannelSelector="R" yChannelSelector="G"/>
        </filter>
    </defs>

    <g filter="url(#chalk)" stroke="var(--chalk)" stroke-linecap="round" stroke-linejoin="round" fill="none">
        <line x1="20"  y1="250" x2="160" y2="250" stroke-width="4"/>
        <line x1="60"  y1="250" x2="60"  y2="20"  stroke-width="4"/>
        <line x1="60"  y1="20"  x2="150" y2="20"  stroke-width="4"/>
        <line x1="60"  y1="55"  x2="95"  y2="20"  stroke-width="3"/>
        <line x1="150" y1="20"  x2="150" y2="55"  stroke-width="3"/>
    </g>

    <circle cx="150" cy="72" r="17"
            stroke="var(--chalk)" stroke-width="3" fill="none"
            filter="url(#chalk)"
            style="opacity:<?= $opacity($show['head']) ?>;transition:opacity 0.4s"/>

    <?php if ($status === 'lost'): ?>
    <g style="opacity:<?= $opacity($show['head']) ?>">
        <line x1="143" y1="68" x2="147" y2="72" stroke="var(--danger)" stroke-width="2.5" stroke-linecap="round"/>
        <line x1="147" y1="68" x2="143" y2="72" stroke="var(--danger)" stroke-width="2.5" stroke-linecap="round"/>
        <line x1="153" y1="68" x2="157" y2="72" stroke="var(--danger)" stroke-width="2.5" stroke-linecap="round"/>
        <line x1="157" y1="68" x2="153" y2="72" stroke="var(--danger)" stroke-width="2.5" stroke-linecap="round"/>
        <path d="M144 79 Q150 76 156 79" stroke="var(--danger)" stroke-width="2" fill="none" stroke-linecap="round"/>
    </g>
    <?php endif; ?>

    <line x1="150" y1="89"  x2="150" y2="160"
          stroke="var(--chalk)" stroke-width="3" stroke-linecap="round"
          filter="url(#chalk)"
          style="opacity:<?= $opacity($show['body']) ?>;transition:opacity 0.4s 0.05s"/>

    <line x1="150" y1="110" x2="120" y2="140"
          stroke="var(--chalk)" stroke-width="3" stroke-linecap="round"
          filter="url(#chalk)"
          style="opacity:<?= $opacity($show['left_arm']) ?>;transition:opacity 0.4s 0.1s"/>

    <line x1="150" y1="110" x2="180" y2="140"
          stroke="var(--chalk)" stroke-width="3" stroke-linecap="round"
          filter="url(#chalk)"
          style="opacity:<?= $opacity($show['right_arm']) ?>;transition:opacity 0.4s 0.15s"/>

    <line x1="150" y1="160" x2="120" y2="200"
          stroke="var(--chalk)" stroke-width="3" stroke-linecap="round"
          filter="url(#chalk)"
          style="opacity:<?= $opacity($show['left_leg']) ?>;transition:opacity 0.4s 0.2s"/>

    <line x1="150" y1="160" x2="180" y2="200"
          stroke="var(--chalk)" stroke-width="3" stroke-linecap="round"
          filter="url(#chalk)"
          style="opacity:<?= $opacity($show['right_leg']) ?>;transition:opacity 0.4s 0.25s"/>
</svg>