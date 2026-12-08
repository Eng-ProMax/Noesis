<?php
set_time_limit(0);
$token = "9194256607:AAFmZcoEO2xn_OoY4CpH499fQmh6J7WIgz4"; // ضع توكن البوت هنا
$api = "https://telegram.org";
$dataFile = "data.json";
$offset = 0;

if (!is_dir("uploads")) mkdir("uploads");

echo "البوت شغال الآن... لا تغلق هذه الصفحة!\n";

while (true) {
    $updates = json_decode(@file_get_contents($api . "getUpdates?offset=$offset&timeout=10"), true);
    if (isset($updates["result"])) {
        foreach ($updates["result"] as $u) {
            $offset = $u["update_id"] + 1;
            $msg = $u["message"] ?? null;
            if (!$msg) continue;

            $chatId = $msg["chat"]["id"];
            $text = trim($msg["text"] ?? $msg["caption"] ?? "");
            $data = json_decode(file_get_contents($dataFile), true);

            // 1. إضافة صورة مع نص: ارسل صورة واكتب بالوصف (اسم النافذة - النص)
            if (isset($msg["photo"])) {
                $photo = end($msg["photo"]);
                $fileInfo = json_decode(file_get_contents($api . "getFile?file_id=" . $photo["file_id"]), true);
                $filePath = $fileInfo["result"]["file_path"];
                $localName = "uploads/" . time() . "_" . rand(100,999) . ".jpg";
                file_put_contents($localName, file_get_contents("https://telegram.org"));

                $parts = explode("-", $text, 2);
                $win = count($parts) == 2 ? trim($parts[0]) : ($data["windows"][0] ?? "عام");
                $cardText = count($parts) == 2 ? trim($parts[1]) : ($text ?: "إشارة جديدة");

                if (!in_array($win, $data["windows"])) $data["windows"][] = $win;
                $data["cards"][] = ["window" => $win, "text" => $cardText, "image" => $localName];
                file_put_contents($dataFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                sendMsg($api, $chatId, "✅ تم إضافة الصورة والنص إلى نافذة ($win)");
            }
            // 2. إضافة بطاقة نصية فقط: نص: اسم النافذة - النص
            elseif (strpos($text, "نص:") === 0) {
                $clean = trim(substr($text, strlen("نص:")));
                $parts = explode("-", $clean, 2);
                $win = count($parts) == 2 ? trim($parts[0]) : ($data["windows"][0] ?? "عام");
                $cardText = count($parts) == 2 ? trim($parts[1]) : $clean;

                if (!in_array($win, $data["windows"])) $data["windows"][] = $win;
                $data["cards"][] = ["window" => $win, "text" => $cardText, "image" => ""];
                file_put_contents($dataFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                sendMsg($api, $chatId, "✅ تم إضافة النص في نافذة ($win)");
            }
            // 3. إضافة نافذة جديدة: نافذة: اسم النافذة
            elseif (strpos($text, "نافذة:") === 0) {
                $win = trim(substr($text, strlen("نافذة:")));
                if ($win && !in_array($win, $data["windows"])) {
                    $data["windows"][] = $win;
                    file_put_contents($dataFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }
                sendMsg($api, $chatId, "✅ تم إضافة النافذة: $win");
            }
            // 4. تغيير اللون: لون: احمر / اخضر / ازرق / بنفسجي / برتقالي
            elseif (strpos($text, "لون:") === 0) {
                $c = trim(substr($text, strlen("لون:")));
                $colors = ["احمر"=>"#dc2626", "اخضر"=>"#16a34a", "ازرق"=>"#2563eb", "بنفسجي"=>"#7c3aed", "برتقالي"=>"#ea580c", "اسود"=>"#111827"];
                $hex = $colors[$c] ?? (strpos($c, "#") === 0 ? $c : "#2563eb");
                $data["color"] = $hex;
                file_put_contents($dataFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                sendMsg($api, $chatId, "🎨 تم تغيير لون المشروع إلى: $c");
            }
            // 5. مسح الكل: مسح الكل
            elseif ($text === "مسح الكل") {
                $data["cards"] = [];
                file_put_contents($dataFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                sendMsg($api, $chatId, "🗑️ تم مسح جميع البطاقات.");
            }
            else {
                $help = "أهلاً بك في لوحة تحكم المشروع 🤟\n\n"
                      . "1️⃣ لإضافة صورة ونص:\nأرسل الصورة واكتب بالوصف:\nالاساسيات - مرحبا\n\n"
                      . "2️⃣ لإضافة نص فقط:\nنص: التحية - شلونك\n\n"
                      . "3️⃣ لإضافة نافذة جديدة:\nنافذة: الارقام\n\n"
                      . "4️⃣ لتغيير لون الموقع:\nلون: اخضر (أو احمر، ازرق، بنفسجي، برتقالي)\n\n"
                      . "5️⃣ لتفريغ البطاقات:\nمسح الكل";
                sendMsg($api, $chatId, $help);
            }
        }
    }
}

function sendMsg($api, $chatId, $text) {
    @file_get_contents($api . "sendMessage?chat_id=$chatId&text=" . urlencode($text));
}
?>
