<form class="list-filter-remove" method="POST" action="<?= e($formAction) ?>">
    <button type="submit" name="_quitarFiltro" value="1" class="button-light">Quitar filtro</button>
</form>
<p class="list-filter-summary">
    <?php if($filter->text === ''){ ?>
        Todos los resultados.
    <?php }else{ ?>
        Búsqueda de <b><?= e($filter->text) ?></b> en <b><?= e($filter->field) ?></b>.
    <?php } ?>
    Ordenado por <b><?= e($filter->orderField) ?></b> (<?= e($direction) ?>).
</p>
