<?php

function get_all_avatars(): array
{
    return [
        // 10 Karakter Orang / Pembaca
        ['id' => 'avatar-01', 'bg' => '#8ec5e8', 'ring' => '#4d8ec0', 'type' => 'person', 'hair' => '#1e293b', 'skin' => '#f3c69f', 'shirt' => '#2b3440', 'acc' => 'sunglasses'],
        ['id' => 'avatar-02', 'bg' => '#f8c8a0', 'ring' => '#e08d58', 'type' => 'hijab',  'hair' => '#3f8f7b', 'skin' => '#f2c39d', 'shirt' => '#d96b6b', 'acc' => 'none'],
        ['id' => 'avatar-03', 'bg' => '#e3b8e8', 'ring' => '#a96db3', 'type' => 'person', 'hair' => '#231f20', 'skin' => '#8d5524', 'shirt' => '#36a2b4', 'acc' => 'headset'],
        ['id' => 'avatar-04', 'bg' => '#d5baf7', 'ring' => '#8f63cf', 'type' => 'wizard', 'hair' => '#6d5dfc', 'skin' => '#f7d1b5', 'shirt' => '#4e79c7', 'acc' => 'none'],
        ['id' => 'avatar-05', 'bg' => '#f6d49c', 'ring' => '#d69e36', 'type' => 'chef',   'hair' => '#6b4423', 'skin' => '#f3c49b', 'shirt' => '#e8e4dc', 'acc' => 'mustache'],
        ['id' => 'avatar-06', 'bg' => '#f7b9ce', 'ring' => '#d96b94', 'type' => 'pigtails','hair'=> '#e65c8a', 'skin' => '#f7d0b5', 'shirt' => '#f07da0', 'acc' => 'none'],
        ['id' => 'avatar-07', 'bg' => '#9ee3c8', 'ring' => '#45ad87', 'type' => 'peci',   'hair' => '#1e1b18', 'skin' => '#b57b4c', 'shirt' => '#f4f1ea', 'acc' => 'none'],
        ['id' => 'avatar-08', 'bg' => '#f3a69b', 'ring' => '#cf5c4c', 'type' => 'pirate', 'hair' => '#4a2e1b', 'skin' => '#e3a87b', 'shirt' => '#6e1f1f', 'acc' => 'eyepatch'],
        ['id' => 'avatar-09', 'bg' => '#a9e6f5', 'ring' => '#43a8c4', 'type' => 'person', 'hair' => '#33b5e5', 'skin' => '#f7d2b8', 'shirt' => '#333a45', 'acc' => 'headphones'],
        ['id' => 'avatar-10', 'bg' => '#c7b8ea', 'ring' => '#7d66b8', 'type' => 'person', 'hair' => '#1f1d1c', 'skin' => '#6f4325', 'shirt' => '#2b8a78', 'acc' => 'glasses'],

        // 10 Karakter Hewan
        ['id' => 'avatar-11', 'bg' => '#f6b3cf', 'ring' => '#d45f8f', 'type' => 'cat',    'hair' => '#f59e42', 'skin' => '#fbd3b5', 'shirt' => '#e05279', 'acc' => 'none'],
        ['id' => 'avatar-12', 'bg' => '#f8d29c', 'ring' => '#d4943a', 'type' => 'dog',    'hair' => '#8c5327', 'skin' => '#f5c79e', 'shirt' => '#4b7bec', 'acc' => 'none'],
        ['id' => 'avatar-13', 'bg' => '#b8e4c9', 'ring' => '#52a876', 'type' => 'bunny',  'hair' => '#f4f6f8', 'skin' => '#f8d7e3', 'shirt' => '#7c9a6e', 'acc' => 'none'],
        ['id' => 'avatar-14', 'bg' => '#f9c2a6', 'ring' => '#dc7343', 'type' => 'fox',    'hair' => '#e86f2c', 'skin' => '#fff4e8', 'shirt' => '#3b6998', 'acc' => 'none'],
        ['id' => 'avatar-15', 'bg' => '#e2cbb8', 'ring' => '#a88467', 'type' => 'bear',   'hair' => '#7a4b2a', 'skin' => '#d4a373', 'shirt' => '#5c7c5c', 'acc' => 'none'],
        ['id' => 'avatar-16', 'bg' => '#cfd8e3', 'ring' => '#788ca3', 'type' => 'panda',  'hair' => '#22252a', 'skin' => '#ffffff', 'shirt' => '#374151', 'acc' => 'none'],
        ['id' => 'avatar-17', 'bg' => '#c4e0e5', 'ring' => '#5b9aa6', 'type' => 'koala',  'hair' => '#8b95a5', 'skin' => '#dce2ec', 'shirt' => '#4a7c59', 'acc' => 'none'],
        ['id' => 'avatar-18', 'bg' => '#e8d5b7', 'ring' => '#b59463', 'type' => 'owl',    'hair' => '#8a5a36', 'skin' => '#e6c79c', 'shirt' => '#5e4b3c', 'acc' => 'none'],
        ['id' => 'avatar-19', 'bg' => '#fbd0b5', 'ring' => '#d9824e', 'type' => 'hamster','hair' => '#e69c53', 'skin' => '#ffe8d6', 'shirt' => '#e07a5f', 'acc' => 'none'],
        ['id' => 'avatar-20', 'bg' => '#b9d8f2', 'ring' => '#5692c7', 'type' => 'penguin','hair' => '#1e293b', 'skin' => '#ffffff', 'shirt' => '#f59e0b', 'acc' => 'none'],
    ];
}

function get_avatar_by_id(?string $avatarId): array
{
    $avatars = get_all_avatars();
    foreach ($avatars as $avatar) {
        if ($avatar['id'] === $avatarId) {
            return $avatar;
        }
    }
    return $avatars[0];
}

function render_avatar_svg(array $av): string
{
    $hair = htmlspecialchars($av['hair'], ENT_QUOTES, 'UTF-8');
    $skin = htmlspecialchars($av['skin'], ENT_QUOTES, 'UTF-8');
    $shirt = htmlspecialchars($av['shirt'], ENT_QUOTES, 'UTF-8');
    $type = $av['type'];
    $acc = $av['acc'];

    $earsOrHat = '';
    if ($type === 'cat') {
        $earsOrHat = "<polygon points='22,42 30,16 42,34' fill='{$hair}'/><polygon points='78,42 70,16 58,34' fill='{$hair}'/>";
    } elseif ($type === 'bunny') {
        $earsOrHat = "<ellipse cx='36' cy='24' rx='7' ry='18' fill='{$hair}'/><ellipse cx='64' cy='24' rx='7' ry='18' fill='{$hair}'/><ellipse cx='36' cy='25' rx='3.5' ry='12' fill='{$skin}'/><ellipse cx='64' cy='25' rx='3.5' ry='12' fill='{$skin}'/>";
    } elseif ($type === 'fox') {
        $earsOrHat = "<polygon points='20,40 28,12 44,32' fill='{$hair}'/><polygon points='80,40 72,12 56,32' fill='{$hair}'/>";
    } elseif ($type === 'bear' || $type === 'panda' || $type === 'koala') {
        $earsOrHat = "<circle cx='28' cy='28' r='11' fill='{$hair}'/><circle cx='72' cy='28' r='11' fill='{$hair}'/>";
    } elseif ($type === 'owl') {
        $earsOrHat = "<polygon points='24,34 28,18 40,30' fill='{$hair}'/><polygon points='76,34 72,18 60,30' fill='{$hair}'/>";
    } elseif ($type === 'hamster') {
        $earsOrHat = "<circle cx='28' cy='31' r='9' fill='{$hair}'/><circle cx='72' cy='31' r='9' fill='{$hair}'/>";
    } elseif ($type === 'wizard') {
        $earsOrHat = "<polygon points='24,36 50,8 76,36' fill='{$hair}'/><rect x='20' y='33' width='60' height='6' rx='3' fill='{$hair}'/>";
    } elseif ($type === 'chef') {
        $earsOrHat = "<rect x='30' y='14' width='40' height='18' rx='8' fill='#ffffff' stroke='#d1d5db' stroke-width='1.5'/><rect x='33' y='26' width='34' height='8' rx='3' fill='#ffffff'/>";
    } elseif ($type === 'peci') {
        $earsOrHat = "<rect x='28' y='20' width='44' height='14' rx='3' fill='#18181b'/>";
    } elseif ($type === 'pirate') {
        $earsOrHat = "<path d='M26,34 Q50,18 74,34 Z' fill='#18181b'/><circle cx='50' cy='27' r='4' fill='#ffffff'/>";
    } elseif ($type === 'pigtails') {
        $earsOrHat = "<circle cx='20' cy='46' r='10' fill='{$hair}'/><circle cx='80' cy='46' r='10' fill='{$hair}'/>";
    }

    $headShape = "<circle cx='50' cy='48' r='22' fill='{$skin}'/>";
    if ($type === 'hijab') {
        $headShape = "<path d='M24,52 C24,24 76,24 76,52 L80,74 L20,74 Z' fill='{$hair}'/><circle cx='50' cy='49' r='17' fill='{$skin}'/>";
    } elseif ($type === 'cat' || $type === 'fox' || $type === 'hamster') {
        $headShape = "<ellipse cx='50' cy='50' rx='24' ry='20' fill='{$hair}'/><ellipse cx='50' cy='55' rx='15' ry='11' fill='{$skin}'/>";
    } elseif ($type === 'owl' || $type === 'penguin') {
        $headShape = "<ellipse cx='50' cy='50' rx='23' ry='22' fill='{$hair}'/><circle cx='50' cy='54' r='14' fill='{$skin}'/>";
    }

    $eyes = "<circle cx='42' cy='47' r='3' fill='#1f2937'/><circle cx='58' cy='47' r='3' fill='#1f2937'/>";
    if ($acc === 'sunglasses') {
        $eyes = "<rect x='33' y='42' width='14' height='9' rx='2' fill='#111827'/><rect x='53' y='42' width='14' height='9' rx='2' fill='#111827'/><line x1='47' y1='46' x2='53' y2='46' stroke='#111827' stroke-width='2.5'/>";
    } elseif ($acc === 'glasses') {
        $eyes = "<circle cx='41' cy='47' r='6.5' fill='none' stroke='#1f2937' stroke-width='2.2'/><circle cx='59' cy='47' r='6.5' fill='none' stroke='#1f2937' stroke-width='2.2'/><line x1='47.5' y1='47' x2='52.5' y2='47' stroke='#1f2937' stroke-width='2.2'/>";
    } elseif ($acc === 'eyepatch') {
        $eyes = "<circle cx='41' cy='47' r='3' fill='#1f2937'/><circle cx='59' cy='47' r='6.5' fill='#111827'/><line x1='28' y1='38' x2='65' y2='46' stroke='#111827' stroke-width='2'/>";
    }

    $headsetOrBand = '';
    if ($acc === 'headset' || $acc === 'headphones') {
        $headsetOrBand = "<path d='M26,48 A24,24 0 0,1 74,48' fill='none' stroke='#374151' stroke-width='4'/><rect x='21' y='42' width='7' height='14' rx='3.5' fill='#374151'/><rect x='72' y='42' width='7' height='14' rx='3.5' fill='#374151'/>";
    }

    $mouth = "<path d='M44,56 Q50,61 56,56' fill='none' stroke='#1f2937' stroke-width='2.3' stroke-linecap='round'/>";
    if ($type === 'owl' || $type === 'penguin') {
        $mouth = "<polygon points='46,52 54,52 50,59' fill='#f59e0b'/>";
    } elseif ($type === 'cat' || $type === 'fox') {
        $mouth = "<polygon points='47,52 53,52 50,56' fill='#ec4899'/><path d='M45,57 Q47.5,60 50,57 Q52.5,60 55,57' fill='none' stroke='#1f2937' stroke-width='2' stroke-linecap='round'/>";
    } elseif ($acc === 'mustache') {
        $mouth = "<path d='M39,57 Q44,53 50,56 Q56,53 61,57' fill='none' stroke='#4b5563' stroke-width='3' stroke-linecap='round'/>";
    }

    $body = "<path d='M22,94 C24,74 36,69 50,69 C64,69 76,74 78,94 Z' fill='{$shirt}'/>";

    return "<svg viewBox='0 0 100 100' width='100%' height='100%' xmlns='http://www.w3.org/2000/svg' aria-hidden='true'>"
        . $earsOrHat
        . $body
        . $headShape
        . $headsetOrBand
        . $eyes
        . $mouth
        . "</svg>";
}

function render_avatar_badge(?string $avatarId, int $size = 84, string $elementId = ''): string
{
    $av = get_avatar_by_id($avatarId);
    $bg = htmlspecialchars($av['bg'], ENT_QUOTES, 'UTF-8');
    $ring = htmlspecialchars($av['ring'], ENT_QUOTES, 'UTF-8');
    $idAttr = $elementId !== '' ? ' id="' . htmlspecialchars($elementId, ENT_QUOTES, 'UTF-8') . '"' : '';

    return sprintf(
        '<div%s style="width:%dpx;height:%dpx;border-radius:50%%;background:%s;border:3px solid %s;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(0,0,0,0.08);transition:all .15s ease;">%s</div>',
        $idAttr,
        $size,
        $size,
        $bg,
        $ring,
        render_avatar_svg($av)
    );
}

function render_avatar_picker(string $selectedId, string $inputName = 'avatar', string $previewTargetId = ''): string
{
    $avatars = get_all_avatars();
    $selected = get_avatar_by_id($selectedId)['id'];
    $pickerId = 'picker_' . substr(md5($inputName . '_' . $selected . '_' . $previewTargetId), 0, 8);

    $html = '<div id="' . $pickerId . '">';
    $html .= '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(68px,1fr));gap:12px;justify-items:center;">';
    foreach ($avatars as $av) {
        $checked = ($av['id'] === $selected) ? 'checked' : '';
        $ring = htmlspecialchars($av['ring'], ENT_QUOTES, 'UTF-8');
        $bg = htmlspecialchars($av['bg'], ENT_QUOTES, 'UTF-8');
        $idAttr = htmlspecialchars($av['id'], ENT_QUOTES, 'UTF-8');
        $nameAttr = htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8');
        $borderStyle = ($av['id'] === $selected)
            ? "border:3.5px solid {$ring};box-shadow:0 0 0 3px rgba(0,0,0,0.06);transform:scale(1.04);"
            : "border:2.5px solid transparent;";

        $html .= "<label data-avatar-item data-bg='{$bg}' data-ring='{$ring}' style='cursor:pointer;position:relative;width:64px;height:64px;border-radius:50%;background:{$bg};overflow:hidden;display:inline-flex;align-items:center;justify-content:center;transition:all .15s ease;{$borderStyle}'>"
            . "<input type='radio' name='{$nameAttr}' value='{$idAttr}' {$checked} style='position:absolute;opacity:0;pointer-events:none;'>"
            . render_avatar_svg($av)
            . "</label>";
    }
    $html .= '</div></div>';

    $targetJs = htmlspecialchars($previewTargetId, ENT_QUOTES, 'UTF-8');

    $html .= <<<SCRIPT
<script>
(function () {
    const root = document.getElementById('{$pickerId}');
    if (!root) return;
    const items = Array.from(root.querySelectorAll('label[data-avatar-item]'));
    const previewEl = '{$targetJs}' ? document.getElementById('{$targetJs}') : null;

    function syncPicker() {
        items.forEach(item => {
            const input = item.querySelector('input[type="radio"]');
            const ring = item.getAttribute('data-ring');
            const bg = item.getAttribute('data-bg');
            if (input && input.checked) {
                item.style.border = '3.5px solid ' + ring;
                item.style.boxShadow = '0 0 0 3px rgba(0,0,0,0.06)';
                item.style.transform = 'scale(1.04)';

                if (previewEl) {
                    const svg = item.querySelector('svg');
                    previewEl.style.background = bg;
                    previewEl.style.borderColor = ring;
                    if (svg) {
                        previewEl.innerHTML = svg.outerHTML;
                    }
                }
            } else {
                item.style.border = '2.5px solid transparent';
                item.style.boxShadow = 'none';
                item.style.transform = 'scale(1)';
            }
        });
    }

    items.forEach(item => {
        const input = item.querySelector('input[type="radio"]');
        if (input) {
            input.addEventListener('change', syncPicker);
        }
    });
})();
</script>
SCRIPT;

    return $html;
}