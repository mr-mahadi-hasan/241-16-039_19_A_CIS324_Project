<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/controllers/AuthController.php';
require __DIR__.'/app/controllers/VehicleController.php';
require __DIR__.'/app/controllers/BookingController.php';
date_default_timezone_set('Asia/Dhaka');
$page=query('page')?:'home';
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        verify_csrf();
        $actions=['register'=>[AuthController::class,'register'],'login'=>[AuthController::class,'login'],'logout'=>[AuthController::class,'logout'],'vehicle_save'=>[VehicleController::class,'save'],'vehicle_delete'=>[VehicleController::class,'delete'],'booking_save'=>[BookingController::class,'save'],'booking_status'=>[BookingController::class,'status'],'booking_delete'=>[BookingController::class,'delete']];
        $action=post('action'); if (!isset($actions[$action])) throw new DomainException('Unknown action.');
        $actions[$action]();
    }
    switch ($page) {
        case 'home': view('home',['vehicles'=>array_slice(Vehicle::all(),0,3),'title'=>'Home']); break;
        case 'vehicles':
            $categories=Vehicle::categories(); $valid=array_merge([0],array_map(fn($c)=>(int)$c['id'],$categories));
            $category=(int)(array_key_exists('category',$_GET)?query('category'):($_COOKIE['rentride_category']??0)); if (!in_array($category,$valid,true)) $category=0;
            if (array_key_exists('category',$_GET)) setcookie('rentride_category',(string)$category,['expires'=>time()+86400*7,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
            view('vehicles',['vehicles'=>Vehicle::all($category),'categories'=>$categories,'category'=>$category,'title'=>'Vehicles']); break;
        case 'login': case 'register': if (user()) go(admin()?'admin':'vehicles'); view($page,['title'=>ucfirst($page)]); break;
        case 'book':
            require_login(); if (admin()) go('admin'); $booking=null;
            if (query('id')!=='') { $booking=Booking::find(id_value(query('id'))); if (!$booking || (int)$booking['user_id']!==user()['id'] || $booking['status']!=='pending') throw new DomainException('Booking not editable.'); }
            $vehicle=Vehicle::find($booking?(int)$booking['vehicle_id']:id_value(query('vehicle_id'))); if (!$vehicle || !$vehicle['is_active']) throw new DomainException('Vehicle is unavailable.');
            view('book',compact('booking','vehicle')+['title'=>'Book vehicle']); break;
        case 'bookings': require_login(); if (admin()) go('admin_bookings'); view('bookings',['bookings'=>Booking::all(user()['id']),'title'=>'My bookings']); break;
        case 'admin': require_admin(); view('admin',['vehicles'=>Vehicle::all(0,false),'bookings'=>Booking::all(),'title'=>'Admin dashboard']); break;
        case 'admin_vehicles': require_admin(); view('admin_vehicles',['vehicles'=>Vehicle::all(0,false),'title'=>'Manage vehicles']); break;
        case 'vehicle_form': require_admin(); $vehicle=query('id')!==''?Vehicle::find(id_value(query('id'))):null; if (query('id')!==''&&!$vehicle) throw new DomainException('Vehicle not found.'); view('vehicle_form',['vehicle'=>$vehicle,'categories'=>Vehicle::categories(),'title'=>'Vehicle details']); break;
        case 'admin_bookings': require_admin(); view('bookings',['bookings'=>Booking::all(),'title'=>'Manage bookings']); break;
        default: http_response_code(404); view('error',['title'=>'Not found','message'=>'Page not found.']);
    }
} catch (DomainException $ex) {
    if ($_SERVER['REQUEST_METHOD']==='POST') { flash('error',$ex->getMessage()); $fallback=match(post('action')){'register'=>'register','login'=>'login','vehicle_save','vehicle_delete'=>'admin_vehicles','booking_save','booking_status','booking_delete'=>admin()?'admin_bookings':'bookings',default=>'home'}; go($fallback); }
    http_response_code(400); view('error',['title'=>'Request error','message'=>$ex->getMessage()]);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    if ($_SERVER['REQUEST_METHOD']==='POST') { flash('error', $ex->getCode()==='23000'?'Duplicate data or a related record prevents this change.':'Database operation failed. Check the setup.'); $fallback=match(post('action')){'register'=>'register','login'=>'login','vehicle_save','vehicle_delete'=>'admin_vehicles',default=>admin()?'admin_bookings':'bookings'}; go($fallback); }
    http_response_code(503); view('error',['title'=>'Database unavailable','message'=>'Check that MySQL is running and database/vehicle_rental_db.sql has been imported.']);
}
