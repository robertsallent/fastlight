<search class="list-filter">
    <div class="list-filter-toolbar">
        <button type="button" class="button-light" data-filter-dialog aria-haspopup="dialog" aria-controls="<?= e($id) ?>">
            <?= e($title) ?>
        </button>
        <?= $removeForm ?>
    </div>
    <dialog class="list-filter-dialog" id="<?= e($id) ?>" aria-labelledby="<?= e($id.'-title') ?>">
        <h2 id="<?= e($id.'-title') ?>"><?= e($title) ?></h2>
        <form method="POST" action="<?= e($formAction) ?>" class="list-filter-form">
            <div class="list-filter-fields">
                <label>Texto de búsqueda <input type="search" name="_texto" value="<?= e($text) ?>" autofocus></label>
                <?php foreach($selects as $name => $select){ ?>
                    <label>
                        <?= e($select['label']) ?>
                        <select name="<?= e($name) ?>">
                            <?php foreach($select['options'] as $label => $value){ ?>
                                <?php $selected = (string) $value === (string) $select['selected']; ?>
                                <option value="<?= e($value) ?>"<?= $selected ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php } ?>
                        </select>
                    </label>
                <?php } ?>
            </div>
            <div class="list-filter-actions">
                <button type="submit" name="_filtrar" value="1" class="button">Aplicar filtro</button>
                <button type="submit" formmethod="dialog" formnovalidate class="button-light">Cancelar</button>
            </div>
        </form>
    </dialog>
</search>
