<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🤖 المساعد الذكي للعيادة (Dental AI Assistant)</h3>
        <p class="text-muted mb-0">يعمل محلياً دون الحاجة للإنترنت بالإجابة من قاعدة معرفة العيادة المعتمدة</p>
    </div>
</div>

<div class="alert alert-warning mb-3">
    <span>⚠️ <strong>ضوابط السلامة الطبية:</strong> المساعد الذكي مخصص للاستفسارات الإدارية وساعات العمل والأسعار المعتمدة وحجز المواعيد فقط، ولا يقدم تشخيصاً طبياً ولا يصف أدوية.</span>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card d-flex flex-column" style="height: 540px;">
            <div class="card-header">
                <h5 class="card-title">💬 محادثة المساعد الإداري</h5>
                <span class="badge badge-success">متصل بقاعدة المعرفة المحلية</span>
            </div>

            <div id="aiChatMessages" class="flex-grow-1 overflow-auto p-2" style="display:flex; flex-direction:column; gap:10px;">
                <?php foreach ($messages as $m): ?>
                    <?php $isUser = $m['sender_type'] === 'user'; ?>
                    <div class="p-3 rounded <?= $isUser ? 'align-self-start bg-primary text-white' : 'align-self-end border border-secondary border-opacity-25' ?>" style="max-width: 82%; white-space: pre-wrap;">
                        <small class="d-block opacity-75 mb-1"><?= $isUser ? 'أنت' : '🤖 مساعد DENTAL PRO' ?></small>
                        <?= Security::e($m['content']) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <form id="aiAskForm" class="mt-3 pt-3 border-top border-secondary border-opacity-25">
                <input type="hidden" name="conversation_id" value="<?= (int)$conversation['id'] ?>">
                <div class="input-group">
                    <input type="text" name="message" id="aiMessageInput" class="form-control" placeholder="اسأل عن ساعات العمل، سعر خدمة، العنوان، أو طريقة الحجز..." required>
                    <button type="submit" class="btn btn-primary px-4" id="aiSendBtn">إرسال 📤</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title">أسئلة سريعة</h5></div>
            <div class="d-flex flex-column gap-2">
                <button type="button" class="btn btn-outline text-end ai-quick-q" data-q="ما هي ساعات العمل وأيام الدوام؟">🕒 ما هي ساعات العمل وأيام الدوام؟</button>
                <button type="button" class="btn btn-outline text-end ai-quick-q" data-q="ما هي أسعار الخدمات المتوفرة؟">💰 ما هي أسعار الخدمات المتوفرة؟</button>
                <button type="button" class="btn btn-outline text-end ai-quick-q" data-q="كم سعر علاج العصب أو التبييض؟">🦷 كم سعر علاج العصب أو التبييض؟</button>
                <button type="button" class="btn btn-outline text-end ai-quick-q" data-q="أين عنوان العيادة وأرقام التواصل؟">📍 أين عنوان العيادة وأرقام التواصل؟</button>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title">ملخص قاعدة المعرفة الحية</h5></div>
            <p class="small mb-1"><strong>العيادة:</strong> <?= Security::e($clinic['clinic_name'] ?? '') ?></p>
            <p class="small mb-1"><strong>الدوام:</strong> <?= Security::e($clinic['working_hours'] ?? '') ?></p>
            <p class="small mb-0"><strong>عدد الخدمات المفعلة:</strong> <?= count($services) ?> خدمة</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('aiAskForm');
    const input = document.getElementById('aiMessageInput');
    const chatBox = document.getElementById('aiChatMessages');
    const sendBtn = document.getElementById('aiSendBtn');

    function appendMsg(text, isUser) {
        const div = document.createElement('div');
        div.className = 'p-3 rounded ' + (isUser ? 'align-self-start bg-primary text-white' : 'align-self-end border border-secondary border-opacity-25');
        div.style.maxWidth = '82%';
        div.style.whiteSpace = 'pre-wrap';

        const small = document.createElement('small');
        small.className = 'd-block opacity-75 mb-1';
        small.textContent = isUser ? 'أنت' : '🤖 مساعد DENTAL PRO';

        const body = document.createTextNode(text);
        div.appendChild(small);
        div.appendChild(body);
        chatBox.appendChild(div);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    chatBox.scrollTop = chatBox.scrollHeight;

    document.querySelectorAll('.ai-quick-q').forEach(btn => {
        btn.addEventListener('click', function () {
            input.value = this.dataset.q;
            form.dispatchEvent(new Event('submit'));
        });
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg) return;

        appendMsg(msg, true);
        input.value = '';
        sendBtn.disabled = true;

        try {
            const fd = new FormData(form);
            fd.set('message', msg);
            const res = await postWithCsrf('<?= route_url('ai/ask') ?>', fd);
            if (res.success) {
                appendMsg(res.reply, false);
            } else {
                appendMsg('عذراً: ' + (res.message || 'تعذر الرد'), false);
            }
        } catch (err) {
            appendMsg('حدث خطأ في الاتصال بالخادم.', false);
        } finally {
            sendBtn.disabled = false;
            input.focus();
        }
    });
});
</script>
