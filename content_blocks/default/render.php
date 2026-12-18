<?php

if (!isset($data) || !is_array($data)) {
    $data = [];
}
if (!isset($fields) || !is_array($fields)) {
    $fields = [];
}

$bvSnippetsDefaultRow = function (string $name, string $html) {
    ?>
    <div class="bv-snippets-cb-default__row">
        <div class="bv-snippets-cb-default__label"><?=htmlspecialcharsbx($name)?></div>
        <div class="bv-snippets-cb-default__value"><?=$html?></div>
    </div>
    <?php
};

$bvSnippetsDefaultFields = null;

$bvSnippetsDefaultFields = function (array $fields, array $data) use (&$bvSnippetsDefaultFields, $bvSnippetsDefaultRow) {
    foreach ($fields as $field) {
        if (!is_array($field)) {
            continue;
        }

        $code = (string)($field['code'] ?? '');
        $name = (string)($field['name'] ?? $code);
        $type = (string)($field['type'] ?? 'string');
        $multiple = !empty($field['multiple']);
        $value = $data[$code] ?? null;

        if ($type === 'group') {
            $subFields = is_array($field['settings']['fields'] ?? null) ? $field['settings']['fields'] : [];

            $items = [];
            if ($multiple) {
                foreach ((array)$value as $item) {
                    if (is_array($item)) {
                        $items[] = $item;
                    }
                }
            } elseif (is_array($value) && $value) {
                $items[] = $value;
            }

            if (!$items) {
                continue;
            }
            ?>
            <div class="bv-snippets-cb-default__group">
                <div class="bv-snippets-cb-default__group-title"><?=htmlspecialcharsbx($name)?></div>
                <?php foreach ($items as $i => $item): ?>
                    <?php if ($multiple): ?>
                        <div class="bv-snippets-cb-default__group-item-title"><?=($i + 1)?>.</div>
                    <?php endif; ?>
                    <?php $bvSnippetsDefaultFields($subFields, $item); ?>
                <?php endforeach; ?>
            </div>
            <?php
            continue;
        }

        if ($multiple) {
            $values = array_values(array_filter((array)$value, static function ($v) {
                return $v !== null && $v !== '';
            }));
        } else {
            $values = ($value !== null && $value !== '') ? [$value] : [];
        }

        if (!$values) {
            continue;
        }

        switch ($type) {
            case 'image':
                ob_start();
                foreach ($values as $src):
                    ?>
                    <img class="bv-snippets-cb-default__image" src="<?=htmlspecialcharsbx((string)$src)?>" alt="">
                <?php endforeach;
                $bvSnippetsDefaultRow($name, (string)ob_get_clean());
                break;

            case 'file':
                ob_start();
                foreach ($values as $src):
                    ?>
                    <a href="<?=htmlspecialcharsbx((string)$src)?>" target="_blank" rel="noopener"><?=htmlspecialcharsbx(basename((string)$src))?></a><br>
                <?php endforeach;
                $bvSnippetsDefaultRow($name, (string)ob_get_clean());
                break;

            case 'bool':
                $bvSnippetsDefaultRow($name, htmlspecialcharsbx($values[0] ? 'Да' : 'Нет'));
                break;

            case 'html':
                $bvSnippetsDefaultRow($name, (string)$values[0]);
                break;

            case 'text':
                $bvSnippetsDefaultRow($name, nl2br(htmlspecialcharsbx((string)$values[0])));
                break;

            default:
                ob_start();
                $first = true;
                foreach ($values as $item):
                    ?><?=$first ? '' : ', '?><?=htmlspecialcharsbx((string)$item)?><?php
                    $first = false;
                endforeach;
                $bvSnippetsDefaultRow($name, (string)ob_get_clean());
                break;
        }
    }
};
?>
<div class="bv-snippets-cb-default">
    <div class="bv-snippets-cb-default__head">
        <div class="bv-snippets-cb-default__title">
            <strong><?=htmlspecialcharsbx((string)($snippetName ?? $snippetCode ?? ''))?></strong>
            <code><?=htmlspecialcharsbx((string)($snippetCode ?? ''))?></code>
        </div>
        <span class="bv-snippets-cb-default__badge">Кодовый шаблон не выбран — выведена заглушка</span>
    </div>
    <div class="bv-snippets-cb-default__body">
        <?php $bvSnippetsDefaultFields($fields, $data); ?>
    </div>
</div>
