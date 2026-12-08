<?php
class AuthController {
    public static function register(): void {
        $name=post('full_name'); $email=strtolower(post('email')); $password=is_string($_POST['password']??null)?$_POST['password']:'';
        if (!preg_match("/^[\\p{L}\\p{M} .'-]{2,80}$/u",$name)) throw new DomainException('Enter a valid name (2–80 characters).');
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email.');
        if (strlen($password)<8 || strlen($password)>72) throw new DomainException('Password must be 8–72 bytes long.');
        if ($password!==($_POST['confirm_password']??null)) throw new DomainException('Passwords do not match.');
        if (User::findByEmail($email)) throw new DomainException('This email is already registered.');
        User::create($name,$email,$password); flash('success','Account created. Please sign in.'); go('login');
    }
    public static function login(): void {
        $email=strtolower(post('email')); $password=is_string($_POST['password']??null)?$_POST['password']:'';
        $record=User::findByEmail($email);
        if (!$record || !password_verify($password,$record['password_hash'])) throw new DomainException('Invalid email or password.');
        session_regenerate_id(true); $_SESSION=[]; $_SESSION['user']=['id'=>(int)$record['id'],'name'=>$record['full_name'],'role'=>$record['role']]; $_SESSION['last_activity']=time(); csrf();
        flash('success','Welcome, '.$record['full_name'].'!'); go($record['role']==='admin'?'admin':'vehicles');
    }
    public static function logout(): void {
        $_SESSION=[]; $p=session_get_cookie_params(); setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']); session_destroy(); go('home');
    }
}
