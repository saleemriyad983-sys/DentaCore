<?php
/**
 * DENTAL PRO - Dental AI Assistant Integration Controller
 * Intelligent clinic guidance, working hours, pricing & FAQ assistance.
 * Operates offline using local clinic database knowledgebase with strict safety guardrails.
 */

require_once __DIR__ . '/../../core/Controller.php';

class AIController extends Controller {

    public function index(): void {
        $this->authorize('ai.use');

        // Fetch or create active conversation session
        $userId = Session::id();
        $stmtConv = $this->db->prepare("
            SELECT * FROM ai_conversations 
            WHERE user_id = :uid 
            ORDER BY last_active_at DESC 
            LIMIT 1
        ");
        $stmtConv->execute([':uid' => $userId]);
        $conversation = $stmtConv->fetch();

        if (!$conversation) {
            $sessionId = bin2hex(random_bytes(16));
            $stmtNew = $this->db->prepare("
                INSERT INTO ai_conversations (session_id, user_id, title, started_at)
                VALUES (:sid, :uid, 'محادثة المساعد الذكي', NOW())
            ");
            $stmtNew->execute([':sid' => $sessionId, ':uid' => $userId]);
            $convId = (int)$this->db->lastInsertId();
            $conversation = ['id' => $convId, 'title' => 'محادثة المساعد الذكي'];

            // Welcome initial message
            $stmtMsg = $this->db->prepare("
                INSERT INTO ai_messages (conversation_id, sender_type, content, created_at)
                VALUES (:cid, 'assistant', :content, NOW())
            ");
            $welcomeText = "مرحباً بك! أنا المساعد الذكي الخاص بنظام DENTAL PRO. أستطيع مساعدتك في الاستفسار عن خدمات العيادة، الأسعار المعتمدة، مواعيد وأيام العمل، والتفاصيل الإدارية. كيف يمكنني خدمتك اليوم؟";
            $stmtMsg->execute([':cid' => $convId, ':content' => $welcomeText]);
        }

        // Fetch messages
        $stmtM = $this->db->prepare("
            SELECT * FROM ai_messages 
            WHERE conversation_id = :cid 
            ORDER BY created_at ASC
        ");
        $stmtM->execute([':cid' => $conversation['id']]);
        $messages = $stmtM->fetchAll();

        // Knowledge base snapshot for context
        $clinic = $this->db->query("SELECT key_name, value_content FROM clinic_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        $services = $this->db->query("SELECT name, default_price, category FROM services WHERE is_active = 1")->fetchAll();

        $this->render('ai/index', [
            'conversation' => $conversation,
            'messages' => $messages,
            'clinic' => $clinic,
            'services' => $services
        ]);
    }

    /**
     * AJAX endpoint to send prompt and receive intelligent guarded response
     */
    public function ask(): void {
        $this->authorize('ai.use');

        $userMessage = trim($_POST['message'] ?? '');
        $convId = (int)($_POST['conversation_id'] ?? 0);

        if (empty($userMessage) || $convId <= 0) {
            $this->json(['success' => false, 'message' => 'الرسالة غير صالحة.'], 400);
        }

        // 1. Save user message
        $stmtU = $this->db->prepare("
            INSERT INTO ai_messages (conversation_id, sender_type, content, created_at)
            VALUES (:cid, 'user', :content, NOW())
        ");
        $stmtU->execute([':cid' => $convId, ':content' => $userMessage]);

        // 2. Strict Guardrails Check: Deny medical diagnosis and drug prescriptions
        $medicalKeywords = ['تشخيص', 'وصفة', 'دواء', 'جرعة', 'مضاد حيوي', 'أموكسيسيلين', 'بنادول', 'أوجمنتين', 'مرض خطير', 'ألم شديد جداً', 'ورم', 'سرطان'];
        $isPrescriptionQuery = false;
        foreach ($medicalKeywords as $kw) {
            if (mb_stripos($userMessage, $kw) !== false && (mb_stripos($userMessage, 'جرعة') !== false || mb_stripos($userMessage, 'علاج') !== false || mb_stripos($userMessage, 'دواء') !== false)) {
                $isPrescriptionQuery = true;
                break;
            }
        }

        if ($isPrescriptionQuery) {
            $reply = "⚠️ **تنبيه طبي وأمني إلزامي**: بصفتي المساعد الذكي الإداري لعيادة الأسنان، **يُحظر عليّ قطعياً وصف الأدوية أو تحديد الجرعات أو إعطاء تشخيص طبي لحالات المرضى** وفق السياسات الطبية للعيادة.\n\nيرجى حجز موعد مع **طبيب الأسنان المختص** في العيادة لإجراء الكشف السريري والأشعة اللازمة وكتابة الوصفة الطبية المعتمدة.";
        } else {
            // Intelligent local knowledge base query (offline-first capability)
            $reply = $this->generateLocalResponse($userMessage);
        }

        // 3. Save assistant response
        $stmtA = $this->db->prepare("
            INSERT INTO ai_messages (conversation_id, sender_type, content, created_at)
            VALUES (:cid, 'assistant', :content, NOW())
        ");
        $stmtA->execute([':cid' => $convId, ':content' => $reply]);

        // Update conversation activity timestamp
        $this->db->prepare("UPDATE ai_conversations SET last_active_at = NOW() WHERE id = :id")->execute([':id' => $convId]);

        $this->json([
            'success' => true,
            'reply' => $reply
        ]);
    }

    private function generateLocalResponse(string $query): string {
        $q = mb_strtolower($query);

        // Fetch latest clinic settings
        $clinic = $this->db->query("SELECT key_name, value_content FROM clinic_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        $clinicName = $clinic['clinic_name'] ?? 'عيادة دنتال برو لطب وجراحة الأسنان';
        $hours = $clinic['working_hours'] ?? 'السبت إلى الخميس: من 9:00 ص حتى 5:00 م';
        $phone = $clinic['clinic_phone'] ?? '0599000000';
        $address = $clinic['clinic_address'] ?? 'قطاع غزة - شارع عمر المختار';
        $curr = $clinic['currency_symbol'] ?? '₪';

        // Check for working hours query
        if (mb_stripos($q, 'ساعات') !== false || mb_stripos($q, 'دوام') !== false || mb_stripos($q, 'وقت') !== false || mb_stripos($q, 'مواعيد العمل') !== false || mb_stripos($q, 'فتح') !== false || mb_stripos($q, 'إغلاق') !== false) {
            return "🕒 **ساعات عمل العيادة الرسمية**:\n- **أيام الدوام**: " . ($clinic['working_days'] ?? 'السبت إلى الخميس') . "\n- **ساعات العمل**: " . $hours . "\n- **يوم الجمعة**: عطلة أسبوعية رسمية.\n\nيمكنك الاتصال على هاتف العيادة: **$phone** لحجز موعد مسبق.";
        }

        // Check for prices and services query
        if (mb_stripos($q, 'سعر') !== false || mb_stripos($q, 'تكلفة') !== false || mb_stripos($q, 'بكم') !== false || mb_stripos($q, 'خدمات') !== false || mb_stripos($q, 'علاج') !== false || mb_stripos($q, 'تنظيف') !== false || mb_stripos($q, 'خلع') !== false || mb_stripos($q, 'عصب') !== false || mb_stripos($q, 'تبييض') !== false || mb_stripos($q, 'زراعة') !== false || mb_stripos($q, 'زيركون') !== false) {
            // Search matching services in DB
            $stmt = $this->db->prepare("
                SELECT name, category, default_price 
                FROM services 
                WHERE is_active = 1 AND (name LIKE :q1 OR category LIKE :q2)
                LIMIT 8
            ");
            $likeQ = "%$query%";
            $stmt->execute([':q1' => $likeQ, ':q2' => $likeQ]);
            $matchedServices = $stmt->fetchAll();

            if (!empty($matchedServices)) {
                $out = "🦷 **الخدمات والأسعار المعتمدة المطابقة لاستفسارك**:\n\n";
                foreach ($matchedServices as $srv) {
                    $out .= "- **" . $srv['name'] . "** (" . $srv['category'] . "): السعر المعتمد **" . number_format($srv['default_price'], 2) . " $curr**\n";
                }
                $out .= "\n*ملاحظة*: الأسعار أعلاه قابلة للتعديل حسب تقييم الطبيب المعالج للحالة الفردية في جلسة الكشف.";
                return $out;
            }

            // General services list if no specific match
            $services = $this->db->query("SELECT name, default_price FROM services WHERE is_active = 1 LIMIT 6")->fetchAll();
            $out = "🦷 **أبرز الخدمات والأسعار المعتمدة في العيادة**:\n\n";
            foreach ($services as $srv) {
                $out .= "- " . $srv['name'] . ": **" . number_format($srv['default_price'], 2) . " $curr**\n";
            }
            $out .= "\nللحصول على قائمة الأسعار الكاملة أو تفاصيل محددة، يمكنك مراجعة قسم الخدمات والأسعار باللوحة.";
            return $out;
        }

        // Check for location or address
        if (mb_stripos($q, 'مكان') !== false || mb_stripos($q, 'عنوان') !== false || mb_stripos($q, 'وين') !== false || mb_stripos($q, 'موقع') !== false) {
            return "📍 **موقع العيادة**:\n" . $address . "\n\nأرقام التواصل للاستدلال: **" . $phone . "** أو جوال العيادة: **" . ($clinic['clinic_mobile'] ?? '') . "**.";
        }

        // Check for booking appointment
        if (mb_stripos($q, 'حجز') !== false || mb_stripos($q, 'موعد') !== false) {
            return "📅 **حجز موعد جديد**:\nيمكنك حجز موعد للمريض مباشرة من خلال الانتقال إلى شاشة **[إدارة المواعيد]** والضغط على زر **'حجز موعد جديد'**، أو تزويد موظف الاستقبال باسم المريض والوقت المفضل للتحقق من جدول المواعيد المتاح ومنع أي تعارض.";
        }

        // Default friendly fallback
        return "أهلاً بك في نظام **$clinicName**.\nأنا في خدمتك لمساعدتك في أي استفسار إداري حول:\n- ساعات العمل والدوام.\n- الخدمات الطبية والأسعار المعتمدة بالعملة الرسمية ($curr).\n- العنوان وأرقام الهواتف الرسمية.\n- خطوات حجز المواعيد وتنظيم الحضور.\n\nيرجى طرح استفسارك بوضوح لأجيبك فوراً!";
    }
}
