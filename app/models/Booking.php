<?php
class Booking {
    public static function all(?int $owner=null): array {
        $sql='SELECT b.*,v.name AS vehicle_name,u.full_name AS customer_name FROM bookings b JOIN vehicles v ON b.vehicle_id=v.id JOIN users u ON b.user_id=u.id';
        $s=db()->prepare($sql.($owner===null?'':' WHERE b.user_id=?').' ORDER BY b.id DESC'); $s->execute($owner===null?[]:[$owner]); return $s->fetchAll();
    }
    public static function find(int $id): ?array { $s=db()->prepare('SELECT * FROM bookings WHERE id=?'); $s->execute([$id]); return $s->fetch() ?: null; }
    private static function lockVehicle(PDO $p,int $id): array {
        $s=$p->prepare('SELECT * FROM vehicles WHERE id=? FOR UPDATE'); $s->execute([$id]); $v=$s->fetch(); if (!$v) throw new DomainException('Vehicle not found.'); return $v;
    }
    private static function assertAvailable(PDO $p,int $vid,string $start,string $end,int $exclude=0): void {
        $s=$p->prepare("SELECT id FROM bookings WHERE vehicle_id=? AND status IN ('pending','confirmed') AND start_date < ? AND end_date > ? AND id <> ? LIMIT 1 FOR UPDATE");
        $s->execute([$vid,$end,$start,$exclude]); if ($s->fetch()) throw new DomainException('This vehicle is already reserved for overlapping dates.');
    }
    public static function save(int $owner,int $vid,string $start,string $end,?int $id=null): void {
        $p=db(); $p->beginTransaction();
        try {
            $v=self::lockVehicle($p,$vid); if (!$v['is_active']) throw new DomainException('Vehicle is not available.');
            if ($id) {
                $s=$p->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE'); $s->execute([$id]); $b=$s->fetch();
                if (!$b || (int)$b['user_id']!==$owner || (int)$b['vehicle_id']!==$vid || $b['status']!=='pending') throw new DomainException('Only your pending bookings can be edited.');
            }
            self::assertAvailable($p,$vid,$start,$end,$id??0);
            $days=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
            // Rate is copied at booking time to preserve historical pricing.
            $rate=$id?$b['daily_rate_snapshot']:$v['daily_rate']; $total=round($days*(float)$rate,2);
            if ($id) { $s=$p->prepare('UPDATE bookings SET start_date=?,end_date=?,total_cost=? WHERE id=?'); $s->execute([$start,$end,$total,$id]); }
            else { $s=$p->prepare('INSERT INTO bookings (user_id,vehicle_id,start_date,end_date,daily_rate_snapshot,total_cost,status) VALUES (?,?,?,?,?,?,?)'); $s->execute([$owner,$vid,$start,$end,$rate,$total,'pending']); }
            $p->commit();
        } catch (Throwable $e) { if ($p->inTransaction()) $p->rollBack(); throw $e; }
    }
    public static function changeStatus(int $id,string $status,?int $owner=null): void {
        $b=self::find($id); if (!$b) throw new DomainException('Booking not found.');
        $p=db(); $p->beginTransaction();
        try {
            self::lockVehicle($p,(int)$b['vehicle_id']);
            $s=$p->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE'); $s->execute([$id]); $b=$s->fetch();
            if (!$b || ($owner!==null && (int)$b['user_id']!==$owner)) throw new DomainException('Booking not found.');
            $allowed=['pending'=>['confirmed','cancelled'],'confirmed'=>['completed','cancelled'],'cancelled'=>[],'completed'=>[]];
            if (!in_array($status,$allowed[$b['status']],true) || ($owner!==null && $status!=='cancelled')) throw new DomainException('Invalid status change.');
            if ($status==='confirmed') self::assertAvailable($p,(int)$b['vehicle_id'],$b['start_date'],$b['end_date'],$id);
            $s=$p->prepare('UPDATE bookings SET status=? WHERE id=?'); $s->execute([$status,$id]); $p->commit();
        } catch (Throwable $e) { if ($p->inTransaction()) $p->rollBack(); throw $e; }
    }
    public static function delete(int $id,?int $owner=null): void {
        $sql="DELETE FROM bookings WHERE id=? AND status IN ('cancelled','pending')"; $args=[$id];
        if ($owner!==null) { $sql.=' AND user_id=?'; $args[]=$owner; }
        $s=db()->prepare($sql); $s->execute($args); if (!$s->rowCount()) throw new DomainException('Only pending or cancelled bookings can be deleted.');
    }
}
