<?php
function pagination($total, $perPage = null, $requested = null) {
    $perPage = $perPage ?? appConfig('pagination.admin');
    $pages = max(1,(int)ceil($total/$perPage));
    $number = filter_var($requested ?? input('page',$_GET),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $page = min($pages,$number === false ? 1 : $number);
    return ['total'=>(int)$total,'per_page'=>$perPage,'page'=>$page,'pages'=>$pages,'offset'=>($page-1)*$perPage];
}
function renderPagination($pager, $path = null, $params = null) {
    if ($pager['total'] === 0) return;
    $path = $path ?? basename($_SERVER['SCRIPT_NAME']);
    $params = $params ?? array_filter($_GET,fn($value)=>is_string($value));
    unset($params['page'],$params['sua']);
    $url = fn($number)=>$path.'?'.http_build_query(array_merge($params,['page'=>$number]));
    ?>
<nav class="list-pagination" aria-label="Phân trang">
  <span><?= min($pager['total'],$pager['offset']+1) ?>–<?= min($pager['total'],$pager['offset']+$pager['per_page']) ?> / <?= $pager['total'] ?></span>
  <div><?php if($pager['page']>1): ?><a class="btn btn-ghost btn-sm" href="<?= h($url($pager['page']-1)) ?>">Trang trước</a><?php endif; ?><span>Trang <?= $pager['page'] ?> / <?= $pager['pages'] ?></span><?php if($pager['page']<$pager['pages']): ?><a class="btn btn-ghost btn-sm" href="<?= h($url($pager['page']+1)) ?>">Trang sau</a><?php endif; ?></div>
</nav>
<?php
}
