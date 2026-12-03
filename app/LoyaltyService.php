<?php
declare(strict_types=1);
final class LoyaltyService {
    public static function generateCode(): string {
        $alphabet='ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $raw=random_bytes(8); $s='';
        for($i=0;$i<8;$i++) $s.=$alphabet[ord($raw[$i]) % strlen($alphabet)];
        return 'BOX-'.substr($s,0,4).'-'.substr($s,4,4);
    }
    public static function issueBatch(PDO $db, int $quantity, int $points=10): array {
        if ($quantity<1 || $quantity>500) throw new InvalidArgumentException('Choose between 1 and 500 codes.');
        $batch='B'.strtoupper(bin2hex(random_bytes(5))); $plain=[];
        $db->beginTransaction();
        try {
            $s=$db->prepare('INSERT INTO box_codes(code_hash,points_value,batch_id) VALUES(?,?,?)');
            for($i=0;$i<$quantity;$i++) {
                do { $code=self::generateCode(); $hash=hash('sha256',$code); $check=$db->prepare('SELECT 1 FROM box_codes WHERE code_hash=?'); $check->execute([$hash]); } while($check->fetchColumn());
                $s->execute([$hash,$points,$batch]); $plain[]=$code;
            }
            $db->commit(); return $plain;
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }
    /** Create one physical product box and issue its permanent one-time code. */
    public static function createProductBox(PDO $db, string $label, int $createdBy, int $points=10): array {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 120) throw new InvalidArgumentException('Enter a box label (maximum 120 characters).');
        if ($points < 1 || $points > 1000) throw new InvalidArgumentException('Points must be between 1 and 1000.');
        $db->beginTransaction();
        try {
            do {
                $code = self::generateCode();
                $hash = hash('sha256', $code);
                $check = $db->prepare('SELECT 1 FROM box_codes WHERE code_hash=?');
                $check->execute([$hash]);
            } while ($check->fetchColumn());
            $batch = 'BOX-' . strtoupper(bin2hex(random_bytes(6)));
            $ins = $db->prepare('INSERT INTO box_codes(code_hash,points_value,batch_id) VALUES(?,?,?)');
            $ins->execute([$hash, $points, $batch]);
            $codeId = (int)$db->lastInsertId();
            $box = $db->prepare('INSERT INTO product_boxes(box_label,code_id,created_by) VALUES(?,?,?)');
            $box->execute([$label, $codeId, $createdBy]);
            $boxId = (int)$db->lastInsertId();
            $db->commit();
            return ['box_id'=>$boxId, 'label'=>$label, 'code'=>$code];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function redeem(PDO $db, int $userId, string $code): int {
        $code=strtoupper(preg_replace('/\s+/', '', trim($code)));
        if (!preg_match('/^BOX-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/',$code)) throw new RuntimeException('That code is invalid or has already been used.');
        $hash=hash('sha256',$code);
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT id,points_value FROM box_codes WHERE code_hash=? AND redeemed_by IS NULL');
            $s->execute([$hash]); $row=$s->fetch();
            if(!$row) throw new RuntimeException('That code is invalid or has already been used.');
            $up=$db->prepare('UPDATE box_codes SET redeemed_by=?,redeemed_at=CURRENT_TIMESTAMP WHERE id=? AND redeemed_by IS NULL');
            $up->execute([$userId,$row['id']]);
            if($up->rowCount()!==1) throw new RuntimeException('That code is invalid or has already been used.');
            $points=(int)$row['points_value'];
            $db->prepare('INSERT INTO redemptions(user_id,code_id,points_earned) VALUES(?,?,?)')->execute([$userId,$row['id'],$points]);
            $db->prepare('UPDATE users SET points=points+? WHERE id=?')->execute([$points,$userId]);
            $db->commit(); return $points;
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }
    public static function claim(PDO $db, int $userId, int $rewardId): void {
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT point_cost FROM rewards WHERE id=? AND active=1'); $s->execute([$rewardId]); $r=$s->fetch();
            if(!$r) throw new RuntimeException('Reward is not available.');
            $cost=(int)$r['point_cost'];
            $u=$db->prepare('UPDATE users SET points=points-? WHERE id=? AND points>=?'); $u->execute([$cost,$userId,$cost]);
            if($u->rowCount()!==1) throw new RuntimeException('You do not have enough points for this reward.');
            $db->prepare('INSERT INTO reward_claims(user_id,reward_id,points_spent) VALUES(?,?,?)')->execute([$userId,$rewardId,$cost]);
            $db->commit();
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }
}
