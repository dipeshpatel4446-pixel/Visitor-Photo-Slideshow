#!/usr/bin/env bash
# Automated smoke/integration tests. Needs: curl, php, running site. Usage: BASE=http://127.0.0.1:8080 bash tests/run_tests.sh
BASE=${BASE:-http://127.0.0.1:8080}; T=$(mktemp -d); PASS=0; FAIL=0
J="$T/visitor.jar"; A="$T/admin.jar"
ok(){ if [ "$2" = "$3" ]; then echo "PASS  $1"; PASS=$((PASS+1)); else echo "FAIL  $1 (expected '$3' got '$2')"; FAIL=$((FAIL+1)); fi; }
jq_(){ php -r '$j=json_decode(stream_get_contents(STDIN),true); $v=$j; foreach(explode(".",$argv[1]) as $k){$v=is_array($v)?($v[$k]??null):null;} echo is_bool($v)?($v?"true":"false"):(is_array($v)?count($v):$v);' "$1"; }
tok(){ curl -s -c "$1" -b "$1" "$BASE/$2" | grep -o 'name="csrf-token" content="[a-f0-9]*"' | head -1 | sed 's/.*content="//;s/"//'; }
php -r '$i=imagecreatetruecolor(80,60);imagejpeg($i,"'$T'/a.jpg");imagepng($i,"'$T'/b.png");imagewebp($i,"'$T'/c.webp");' 
echo "<?php echo 'hacked';" > "$T/evil.php"; cp "$T/evil.php" "$T/evil.jpg"
head -c 6000000 /dev/urandom > "$T/big.jpg"
up(){ # name email consent batch file [token]
  curl -s -b "$J" -H "X-CSRF-Token: $TOK" -F "name=$1" -F "email=$2" -F "consent=$3" -F "batch_id=$4" -F "photos[]=@$5" "$BASE/api/upload.php"; }
TOK=$(tok $J upload.php); [ -n "$TOK" ] && echo "PASS  CSRF token issued" || echo "FAIL  no CSRF token"
B1=aaaaaaaaaaaaaaaa1111; B2=bbbbbbbbbbbbbbbb2222; B3=cccccccccccccccc3333
R=$(up "Alice Test" "alice@example.com" 1 $B1 $T/a.jpg); ok "new visitor upload ok" "$(echo $R | jq_ ok)" true; ok "new visitor is not returning" "$(echo $R | jq_ returning)" false
R=$(up "Alice Test" "ALICE@example.com" 1 $B2 $T/b.png); ok "returning visitor identified (case-insensitive email)" "$(echo $R | jq_ returning)" true
ok "returning visitor sees previous photos" "$(echo $R | jq_ previous)" 1
ok "no duplicate visitor row" "$(mariadb -N -e "select count(*) from visitor_slideshow.visitors where email='alice@example.com'")" 1
R=$(up "Alice Test" "alice@example.com" 1 $B2 $T/c.webp); ok "webp accepted" "$(echo $R | jq_ ok)" true
R=$(up "Bob" "bob@example.com" 0 $B3 $T/a.jpg); ok "consent missing rejected" "$(echo $R | jq_ ok)" false
ok "no visitor created without consent" "$(mariadb -N -e "select count(*) from visitor_slideshow.visitors where email='bob@example.com'")" 0
R=$(up "Bob" "not-an-email" 1 $B3 $T/a.jpg); ok "bad email rejected" "$(echo $R | jq_ ok)" false
R=$(up "Bob" "bob@example.com" 1 $B3 $T/evil.jpg); ok "PHP disguised as .jpg rejected (MIME check)" "$(echo $R | jq_ ok)" false
R=$(up "Bob" "bob@example.com" 1 $B3 $T/evil.php); ok ".php file rejected" "$(echo $R | jq_ ok)" false
R=$(up "Bob" "bob@example.com" 1 $B3 $T/big.jpg); ok "6 MB file rejected" "$(echo $R | jq_ ok)" false
ok "rejected uploads leave no visitor" "$(mariadb -N -e "select count(*) from visitor_slideshow.visitors where email='bob@example.com'")" 0
R=$(curl -s -X POST -F "name=X Y" -F "email=x@y.com" -F "consent=1" -F "batch_id=$B3" -F "photos[]=@$T/a.jpg" "$BASE/api/upload.php"); ok "upload without CSRF token rejected" "$(echo $R | jq_ ok)" false
# per-batch cap: 10 allowed, 11th refused
for i in $(seq 1 10); do R=$(up "Carol Cap" "carol@example.com" 1 dddddddddddddddd4444 $T/a.jpg); done; ok "10th photo in batch accepted" "$(echo $R | jq_ ok)" true
R=$(up "Carol Cap" "carol@example.com" 1 dddddddddddddddd4444 $T/a.jpg); ok "11th photo in batch refused" "$(echo $R | jq_ ok)" false
# concurrent uploads, same new email, 8 parallel requests
for i in $(seq 1 8); do up "Dave Par" "dave@example.com" 1 eeeeeeeeeeeeeeee555$i $T/a.jpg >/dev/null & done; wait
ok "concurrent uploads: one visitor row" "$(mariadb -N -e "select count(*) from visitor_slideshow.visitors where email='dave@example.com'")" 1
ok "concurrent uploads: all 8 photos stored" "$(mariadb -N -e "select count(*) from visitor_slideshow.photos p join visitor_slideshow.visitors v on v.id=p.visitor_id where v.email='dave@example.com'")" 8
ok "stored files = DB rows" "$(ls $(dirname $0)/../uploads/photos | grep -vc gitkeep)" "$(mariadb -N -e "select count(*) from visitor_slideshow.photos")"
ok "stored filenames are random hex" "$(ls $(dirname $0)/../uploads/photos | grep -v gitkeep | grep -vcE '^[a-f0-9]{32}\.(jpg|png|webp)$')" 0
# slideshow feed
ok "slideshow feed has approved photos" "$(curl -s $BASE/api/slideshow.php | jq_ photos)" 21
# unauthorised access
ok "admin dashboard redirects when logged out" "$(curl -s -o /dev/null -w '%{http_code}' $BASE/admin/dashboard.php)" 302
ok "photo-actions API refuses anonymous user" "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d 'action=delete&id=1' $BASE/api/photo-actions.php)" 401
ok ".env / config not web readable (Apache rule file present)" "$(test -f $(dirname $0)/../config/.htaccess && echo y)" y
# admin login
ATOK=$(tok $A admin/login.php)
c=$(curl -s -o /dev/null -w '%{http_code}' -b $A -c $A -d "csrf_token=$ATOK&username=admin&password=wrong" $BASE/admin/login.php); ok "wrong password stays on login (200)" "$c" 200
c=$(curl -s -o /dev/null -w '%{http_code}' -b $A -c $A -d "csrf_token=$ATOK&username=admin&password=ChangeMe@123" $BASE/admin/login.php); ok "correct login redirects (302)" "$c" 302
ok "dashboard loads when logged in" "$(curl -s -o /dev/null -w '%{http_code}' -b $A $BASE/admin/dashboard.php)" 200
for p in visitors photos settings; do ok "admin/$p.php loads" "$(curl -s -o /dev/null -w '%{http_code}' -b $A $BASE/admin/$p.php)" 200; done
ATOK=$(tok $A admin/photos.php)
PID=$(mariadb -N -e "select id from visitor_slideshow.photos order by id limit 1")
adm(){ curl -s -b $A -H "X-CSRF-Token: $ATOK" -d "action=$1&id=$2" $BASE/api/photo-actions.php; }
R=$(curl -s -b $A -d "action=reject&id=$PID" $BASE/api/photo-actions.php); ok "admin action without CSRF refused" "$(echo $R | jq_ ok)" false
R=$(adm reject $PID); ok "reject photo" "$(echo $R | jq_ status)" rejected
ok "rejected photo leaves slideshow" "$(curl -s $BASE/api/slideshow.php | jq_ photos)" 20
R=$(adm approve $PID); ok "approve photo" "$(echo $R | jq_ status)" approved
ok "approved photo returns to slideshow" "$(curl -s $BASE/api/slideshow.php | jq_ photos)" 21
# manual-approval mode: new photo pending and hidden
mariadb -e "update visitor_slideshow.settings set setting_value='0' where setting_key='auto_approve'"
R=$(up "Eve Pend" "eve@example.com" 1 ffffffffffffffff6666 $T/a.jpg); ok "manual mode: photo is pending" "$(echo $R | jq_ status)" pending
ok "pending photo not in slideshow" "$(curl -s $BASE/api/slideshow.php | jq_ photos)" 21
mariadb -e "update visitor_slideshow.settings set setting_value='1' where setting_key='auto_approve'"
# disable slideshow
mariadb -e "update visitor_slideshow.settings set setting_value='0' where setting_key='slideshow_enabled'"
ok "disabled slideshow serves no photos" "$(curl -s $BASE/api/slideshow.php | jq_ photos)" 0
mariadb -e "update visitor_slideshow.settings set setting_value='1' where setting_key='slideshow_enabled'"
# delete photo + file
FN=$(mariadb -N -e "select filename from visitor_slideshow.photos where id=$PID")
R=$(adm delete $PID); ok "delete photo" "$(echo $R | jq_ ok)" true
ok "deleted photo file removed from disk" "$(test -f $(dirname $0)/../uploads/photos/$FN && echo exists || echo gone)" gone
# delete visitor cascades
VID=$(mariadb -N -e "select id from visitor_slideshow.visitors where email='dave@example.com'")
R=$(adm delete_visitor $VID); ok "delete visitor" "$(echo $R | jq_ ok)" true
ok "visitor's photos cascade-deleted" "$(mariadb -N -e "select count(*) from visitor_slideshow.photos where visitor_id=$VID")" 0
ok "stored files still = DB rows after deletes" "$(ls $(dirname $0)/../uploads/photos | grep -vc gitkeep)" "$(mariadb -N -e "select count(*) from visitor_slideshow.photos")"
# XSS escaping
up "<script>alert(1)</script>" "xss@example.com" 1 9999999999999999aaaa $T/a.jpg >/dev/null
ok "XSS name escaped in admin page" "$(curl -s -b $A "$BASE/admin/visitors.php" | grep -c '<script>alert(1)</script>')" 0
# logout
c=$(curl -s -o /dev/null -w '%{http_code}' -b $A -c $A -d "csrf_token=$ATOK" $BASE/admin/logout.php); 
ok "after logout dashboard redirects" "$(curl -s -o /dev/null -w '%{http_code}' -b $A $BASE/admin/dashboard.php)" 302
for p in index.php upload.php slideshow.php admin/login.php; do ok "$p loads" "$(curl -s -o /dev/null -w '%{http_code}' $BASE/$p)" 200; done
echo; echo "Result: $PASS passed, $FAIL failed"; [ $FAIL -eq 0 ]
