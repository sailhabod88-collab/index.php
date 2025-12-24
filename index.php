<?php
// 1. إعدادات الـ API - تأكد أن المفتاح صحيح
$apiKey = "AIzaSyCaPINoJhBL8yorru1RTWCM0KlqXPbml5Q"; 

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action == "generate") {
        $topic = $_POST['topic'];
        $prompt = "أعطني سؤالاً وزارياً عراقياً عن موضوع ($topic). الرد يجب أن يكون بصيغة JSON فقط كالتالي: {\"poetry\":\"..\", \"question\":\"..\", \"answer\":\"..\"}";
    } else {
        $p = $_POST['poetry']; $q = $_POST['question']; $a = $_POST['ans'];
        $prompt = "في النص: ($p)، السؤال: ($q). إجابة الطالب: ($a). هل الإجابة صحيحة؟ أجب بـ (صح) أو (خطأ) مع تصحيح بسيط جداً.";
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
    $data = ["contents" => [["parts" => [["text" => $prompt]]]]];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    // حل مشكلة الاتصال في الاستضافات المجانية InfinityFree
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // زيادة وقت الانتظار

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        echo json_encode(["error_msg" => "عطل في السيرفر: " . $error]);
    } else {
        echo $response;
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة القواعد الذكية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* دمج التصميم الخاص بك وتنسيق الصورة */
        :root {
            --primary: #6366f1; --dark: #0f172a; --dark-light: #1e293b; --white: #ffffff;
            --success: #22c55e; --danger: #ef4444;
        }
        body { font-family: 'Cairo', sans-serif; background: var(--dark); color: var(--white); margin: 0; padding: 20px; direction: rtl; }
        .container { max-width: 600px; margin: 0 auto; }
        .card { background: var(--dark-light); border-radius: 20px; padding: 25px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .poetry-box { background: rgba(0,0,0,0.4); padding: 20px; border-radius: 15px; border-right: 5px solid var(--primary); font-size: 1.3rem; text-align: center; margin: 20px 0; color: #f1f5f9; }
        input, select { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #334155; background: #0f172a; color: white; margin-bottom: 15px; box-sizing: border-box; font-family: 'Cairo'; }
        .btn { width: 100%; padding: 15px; border-radius: 10px; border: none; font-weight: bold; cursor: pointer; transition: 0.3s; font-size: 1.1rem; }
        .btn-gen { background: var(--primary); color: white; margin-bottom: 10px; }
        .btn-check { background: var(--success); color: white; }
        .hidden { display: none; }
        .status-msg { margin-top: 15px; padding: 15px; border-radius: 10px; font-weight: bold; text-align: center; }
        .error { background: rgba(239, 68, 68, 0.2); color: var(--danger); border: 1px solid var(--danger); }
        .success { background: rgba(34, 197, 94, 0.2); color: var(--success); border: 1px solid var(--success); }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h2 style="text-align:center;"><i class="fas fa-brain"></i> مصحح القواعد الذكي</h2>
        
        <label>اختر الموضوع الوزاري:</label>
        <select id="topicSelect">
            <option value="الاستفهام">الاستفهام</option>
            <option value="النفي">النفي</option>
            <option value="التوكيد">التوكيد</option>
            <option value="التقديم والتأخير">التقديم والتأخير</option>
        </select>
        
        <button class="btn btn-gen" onclick="fetchQuestion()"><i class="fas fa-sync-alt"></i> توليد سؤال جديد</button>

        <div id="loader" class="hidden text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p>جاري الاتصال بـ Gemini...</p></div>

        <div id="quizArea" class="hidden">
            <div class="poetry-box" id="qPoetry"></div>
            <p id="qText" style="font-weight:bold; color:var(--primary);"></p>
            <input type="text" id="userAns" placeholder="اكتب إجابتك هنا...">
            <button class="btn btn-check" onclick="checkAns()">تحقق من الإجابة</button>
            <div id="result" class="status-msg hidden"></div>
        </div>
    </div>
</div>

<script>
async function fetchQuestion() {
    const loader = document.getElementById('loader');
    const quizArea = document.getElementById('quizArea');
    const result = document.getElementById('result');
    
    loader.classList.remove('hidden');
    quizArea.classList.add('hidden');
    result.classList.add('hidden');

    const formData = new FormData();
    formData.append('action', 'generate');
    formData.append('topic', document.getElementById('topicSelect').value);

    try {
        const resp = await fetch('', { method: 'POST', body: formData });
        const data = await resp.json();
        
        if(data.error_msg) throw new Error(data.error_msg);

        // تنظيف وحل مشاكل تنسيق JSON من Gemini
        let rawContent = data.candidates[0].content.parts[0].text;
        let cleanJson = rawContent.replace(/```json|```/g, "").trim();
        const q = JSON.parse(cleanJson);

        document.getElementById('qPoetry').innerText = q.poetry;
        document.getElementById('qText').innerText = q.question;
        quizArea.classList.remove('hidden');
    } catch (e) {
        alert("خطأ: السيرفر لا يستجيب. تأكد من إعدادات الاستضافة أو مفتاح API.");
        console.error(e);
    } finally {
        loader.classList.add('hidden');
    }
}

async function checkAns() {
    const loader = document.getElementById('loader');
    const result = document.getElementById('result');
    const ans = document.getElementById('userAns').value;
    
    if(!ans) return alert("يرجى كتابة إجابة");

    loader.classList.remove('hidden');
    result.classList.add('hidden');

    const formData = new FormData();
    formData.append('action', 'verify');
    formData.append('poetry', document.getElementById('qPoetry').innerText);
    formData.append('question', document.getElementById('qText').innerText);
    formData.append('ans', ans);

    try {
        const resp = await fetch('', { method: 'POST', body: formData });
        const data = await resp.json();
        const aiResponse = data.candidates[0].content.parts[0].text;

        result.classList.remove('hidden');
        result.className = aiResponse.includes("صح") ? "status-msg success" : "status-msg error";
        result.innerHTML = aiResponse;
    } catch (e) {
        alert("فشل التحقق من الإجابة");
    } finally {
        loader.classList.add('hidden');
    }
}
</script>
</body>
</html>
