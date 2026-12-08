<?php
class VehicleController {
    public static function save(): void {
        require_admin(); $id=post('id')!==''?id_value(post('id')):null;
        $name=post('name'); $reg=strtoupper(post('registration_no')); $desc=post('description');
        $category=id_value(post('category_id')); $seats=id_value(post('seats')); $rate=post('daily_rate');
        if ($name==='' || strlen($name)>100 || !preg_match('/^[A-Z0-9 -]{3,30}$/',$reg)) throw new DomainException('Check the vehicle name and registration number.');
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/',$rate) || (float)$rate<=0 || $seats>60 || strlen($desc)>500) throw new DomainException('Check rate, seats and description.');
        if (!in_array($category,array_map(fn($c)=>(int)$c['id'],Vehicle::categories()),true)) throw new DomainException('Invalid category.');
        if ($id && !Vehicle::find($id)) throw new DomainException('Vehicle not found.');
        Vehicle::save(['category_id'=>$category,'name'=>$name,'registration_no'=>$reg,'daily_rate'=>$rate,'seats'=>$seats,'description'=>$desc,'is_active'=>post('is_active')==='1'?1:0],$id);
        flash('success','Vehicle saved.'); go('admin_vehicles');
    }
    public static function delete(): void { require_admin(); Vehicle::delete(id_value(post('id'))); flash('success','Vehicle deleted.'); go('admin_vehicles'); }
}
