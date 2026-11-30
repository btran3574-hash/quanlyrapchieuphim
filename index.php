<?php
require 'app.php';
$u = currentUser();
if ($u && $u['VaiTro'] === 'QuanTriVien' && !appearancePreview() && input('view', $_GET) !== 'live') redirect('dashboard.php');

require_once APP_ROOT . '/services/home_queries.php';
$q = input('q',$_GET);
$selectedGenre = input('theloai',$_GET);
$targetMovie = input('phim',$_GET);
$home = appearancePublic('home');
$showAll = input('all',$_GET) === '1';
[$movies,$featured,$movieTotal,$moviePager] = homeMovies($home,$q,$selectedGenre,$showAll,$targetMovie);
$allGenres = query('SELECT MaTheLoai,TenTheLoai FROM theloai ORDER BY TenTheLoai')->fetchAll(PDO::FETCH_KEY_PAIR);
$shows = homeShowButtons($movies,$featured);
$byMovie = [];
foreach($shows as $show) $byMovie[$show['MaPhim']][] = $show;
$visibleShows = homeUpcomingShows($home,$q,$selectedGenre,$targetMovie);
$bannerSettings = appearancePublic('banners');
$customBanners = $bannerSettings['enabled'] ? array_values(array_filter($bannerSettings['items'],fn($item)=>$item['enabled'] && $item['image']!=='')) : [];
$bannerIds = array_values(array_unique(array_filter(array_map(fn($item)=>$item['movie'],$customBanners))));
$bannerMovies = [];
if($bannerIds) {
    $marks=implode(',',array_fill(0,count($bannerIds),'?'));
    $bannerMovies=query("SELECT MaPhim FROM phim WHERE TrangThai<>'NgungChieu' AND MaPhim IN ($marks)",$bannerIds)->fetchAll(PDO::FETCH_COLUMN);
}

publicHead('Trang chủ · Rạp Việt');
require APP_ROOT . '/views/public/home.php';
