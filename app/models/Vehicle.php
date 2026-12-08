<?php
class Vehicle {
    public static function categories(): array { return db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll(); }
    public static function all(int $category=0,bool $activeOnly=true): array {
        $sql='SELECT v.*,c.name AS category FROM vehicles v JOIN categories c ON c.id=v.category_id WHERE 1=1'; $params=[];
        if ($activeOnly) $sql.=' AND v.is_active=1';
        if ($category>0) { $sql.=' AND v.category_id=?'; $params[]=$category; }
        $s=db()->prepare($sql.' ORDER BY v.id DESC'); $s->execute($params); return $s->fetchAll();
    }
    public static function find(int $id): ?array { $s=db()->prepare('SELECT v.*,c.name AS category FROM vehicles v JOIN categories c ON c.id=v.category_id WHERE v.id=?'); $s->execute([$id]); return $s->fetch() ?: null; }
    public static function save(array $v, ?int $id=null): void {
        $args=[$v['category_id'],$v['name'],$v['registration_no'],$v['daily_rate'],$v['seats'],$v['description'],$v['is_active']];
        if ($id) { $args[]=$id; $s=db()->prepare('UPDATE vehicles SET category_id=?,name=?,registration_no=?,daily_rate=?,seats=?,description=?,is_active=? WHERE id=?'); }
        else { $s=db()->prepare('INSERT INTO vehicles (category_id,name,registration_no,daily_rate,seats,description,is_active) VALUES (?,?,?,?,?,?,?)'); }
        $s->execute($args);
    }
    public static function delete(int $id): void { $s=db()->prepare('DELETE FROM vehicles WHERE id=?'); $s->execute([$id]); }
}
