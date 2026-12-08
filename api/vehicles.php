<?php
require __DIR__.'/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD']!=='GET') { header('Allow: GET'); http_response_code(405); echo json_encode(['error'=>'GET required']); exit; }
try {
    $raw=query('category'); $category=$raw===''?0:filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if ($category===false) { http_response_code(400); echo json_encode(['error'=>'Invalid category']); exit; }
    $vehicles=array_map(fn($v)=>['id'=>(int)$v['id'],'name'=>$v['name'],'category'=>$v['category'],'daily_rate'=>$v['daily_rate'],'seats'=>(int)$v['seats'],'description'=>$v['description'],'photo'=>vehicle_photo($v['name'])],Vehicle::all($category));
    echo json_encode(['vehicles'=>$vehicles],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch (Throwable $e) { error_log($e->getMessage()); http_response_code(503); echo json_encode(['error'=>'Service temporarily unavailable']); }
