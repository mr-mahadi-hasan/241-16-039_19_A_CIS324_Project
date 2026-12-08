<?php
class BookingController {
    public static function save(): void {
        require_login(); if (admin()) throw new DomainException('Please use a customer account to make bookings.');
        $start=post('start_date'); $end=post('end_date');
        if (!valid_date($start) || !valid_date($end) || $start<date('Y-m-d') || $end<=$start || (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days>30) throw new DomainException('Select a valid future rental period of 1–30 days.');
        Booking::save(user()['id'],id_value(post('vehicle_id')),$start,$end,post('id')!==''?id_value(post('id')):null); flash('success','Booking saved successfully.'); go('bookings');
    }
    public static function status(): void { require_login(); Booking::changeStatus(id_value(post('id')),post('status'),admin()?null:user()['id']); flash('success','Booking status updated.'); go(admin()?'admin_bookings':'bookings'); }
    public static function delete(): void { require_login(); Booking::delete(id_value(post('id')),admin()?null:user()['id']); flash('success','Booking deleted.'); go(admin()?'admin_bookings':'bookings'); }
}
