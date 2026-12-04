<?php
// contact.php – SEND A SIGNAL

require_once __DIR__ . '/config/site.php';

$page = 'contact';
$page_title = 'Contact Us – Total Gaming Esports';
$page_description = 'Get in touch with the Black Fleet. Business, sponsorships, recruitment, and media inquiries.';

// Optional pre-selected department from URL (e.g. ?dept=Sponsorship)
$default_dept = isset($_GET['dept']) ? htmlspecialchars($_GET['dept']) : 'General';
$valid_depts = ['Business', 'Sponsorship', 'Recruitment', 'Media', 'Support', 'General'];
if (!in_array($default_dept, $valid_depts)) {
    $default_dept = 'General';
}

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "CONTACT US";
$banner_tag = "SEND A SIGNAL";
$banner_desc = "Get in touch with the Black Fleet for business, sponsorships, recruitment, and media inquiries.";
$breadcrumbs = ["Contact" => ""];
include __DIR__ . '/includes/banner.php';
?>

<section class="section">
    <div class="container">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            
            <!-- LEFT: CONTACT INFO -->
            <div data-aos="fade-right">
                <h2 class="text-3xl font-bebas tracking-wide mb-6">HEADQUARTERS</h2>
                <p class="text-gray-mid mb-8">
                    We typically respond within 24-48 hours. Please select the appropriate department when sending your message to ensure it reaches the right team.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-10">
                    <div class="glass-card-sm p-6 flex flex-col gap-3">
                        <i class="fas fa-envelope text-2xl text-gold"></i>
                        <div class="font-bold">Business Email</div>
                        <a href="mailto:<?= SITE_BUSINESS_EMAIL ?>" class="text-sm text-gray-mid hover:text-gold transition-colors"><?= SITE_BUSINESS_EMAIL ?></a>
                    </div>
                    
                    <div class="glass-card-sm p-6 flex flex-col gap-3">
                        <i class="fas fa-clock text-2xl text-gold"></i>
                        <div class="font-bold">Response Time</div>
                        <div class="text-sm text-gray-mid">24-48 Hours</div>
                    </div>

                    <div class="glass-card-sm p-6 flex flex-col gap-3">
                        <i class="fas fa-map-marker-alt text-2xl text-gold"></i>
                        <div class="font-bold">Location</div>
                        <div class="text-sm text-gray-mid">India</div>
                    </div>

                    <div class="glass-card-sm p-6 flex flex-col gap-3">
                        <i class="fas fa-share-alt text-2xl text-gold"></i>
                        <div class="font-bold">Social Media</div>
                        <div class="flex gap-3 text-sm">
                            <a href="<?= SOCIAL_YOUTUBE ?>" target="_blank" class="text-gray-mid hover:text-gold"><i class="fab fa-youtube"></i></a>
                            <a href="<?= SOCIAL_INSTAGRAM ?>" target="_blank" class="text-gray-mid hover:text-gold"><i class="fab fa-instagram"></i></a>
                            <a href="<?= SOCIAL_TWITTER ?>" target="_blank" class="text-gray-mid hover:text-gold"><i class="fab fa-twitter"></i></a>
                            <a href="<?= SOCIAL_DISCORD ?>" target="_blank" class="text-gray-mid hover:text-gold"><i class="fab fa-discord"></i></a>
                        </div>
                    </div>
                </div>

                <h3 class="font-bold text-lg mb-4 text-gray-mid uppercase tracking-widest">Departments</h3>
                <div class="flex flex-wrap gap-2">
                    <?php foreach($valid_depts as $dept): ?>
                    <button class="dept-quick-btn px-4 py-2 bg-black-3 border border-black-5 rounded text-sm hover:border-gold hover:text-gold transition-all <?= $dept === $default_dept ? 'border-gold text-gold' : 'text-gray-mid' ?>" data-dept="<?= $dept ?>">
                        <?= $dept ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RIGHT: CONTACT FORM -->
            <div data-aos="fade-left">
                <div class="glass-card p-8">
                    <h2 class="text-2xl font-bold mb-6">Send a Message</h2>
                    
                    <form id="contact-form" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label">Your Name</label>
                                <input type="text" name="name" class="form-input" required minlength="2" placeholder="John Doe">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-input" required placeholder="john@example.com">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Department</label>
                            <div class="relative">
                                <select name="department" id="department-select" class="form-input appearance-none">
                                    <?php foreach($valid_depts as $dept): ?>
                                    <option value="<?= $dept ?>" <?= $dept === $default_dept ? 'selected' : '' ?>><?= $dept ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-mid">
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" class="form-input" required placeholder="How can we help?">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-input" rows="5" required minlength="10" placeholder="Your message here..."></textarea>
                        </div>

                        <button type="submit" id="contact-submit-btn" class="btn btn-gold w-full mt-4">
                            <i class="fas fa-paper-plane mr-2"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- FAQ SECTION -->
<section class="section bg-tg-dark border-t border-black-5">
    <div class="container max-w-4xl">
        <div class="text-center mb-12" data-aos="fade-up">
            <div class="section-label">QUICK ANSWERS</div>
            <h2 class="section-title">FREQUENTLY ASKED <span>QUESTIONS</span></h2>
        </div>

        <div class="space-y-4" data-aos="fade-up" data-aos-delay="100">
            <!-- FAQ 1 -->
            <div class="faq-item glass-card-sm p-6 cursor-pointer group">
                <div class="faq-question flex justify-between items-center font-bold text-lg">
                    <span>How can I join the team?</span>
                    <i class="fas fa-chevron-down text-gray-mid transition-transform group-[.open]:rotate-180"></i>
                </div>
                <div class="faq-answer text-gray-mid text-sm mt-0 max-h-0 overflow-hidden transition-all duration-300 opacity-0 group-[.open]:max-h-[200px] group-[.open]:mt-4 group-[.open]:opacity-100">
                    We frequently hold open tryouts and scouting events. Keep an eye on our social media channels for announcements. You can also send your gaming portfolio/stats to our Recruitment department using the form above.
                </div>
            </div>

            <!-- FAQ 2 -->
            <div class="faq-item glass-card-sm p-6 cursor-pointer group">
                <div class="faq-question flex justify-between items-center font-bold text-lg">
                    <span>How do I become a sponsor?</span>
                    <i class="fas fa-chevron-down text-gray-mid transition-transform group-[.open]:rotate-180"></i>
                </div>
                <div class="faq-answer text-gray-mid text-sm mt-0 max-h-0 overflow-hidden transition-all duration-300 opacity-0 group-[.open]:max-h-[200px] group-[.open]:mt-4 group-[.open]:opacity-100">
                    For sponsorship and partnership opportunities, please select "Sponsorship" in the contact form or email our business team directly at <?= SITE_BUSINESS_EMAIL ?>.
                </div>
            </div>

            <!-- FAQ 3 -->
            <div class="faq-item glass-card-sm p-6 cursor-pointer group">
                <div class="faq-question flex justify-between items-center font-bold text-lg">
                    <span>When is the next tournament?</span>
                    <i class="fas fa-chevron-down text-gray-mid transition-transform group-[.open]:rotate-180"></i>
                </div>
                <div class="faq-answer text-gray-mid text-sm mt-0 max-h-0 overflow-hidden transition-all duration-300 opacity-0 group-[.open]:max-h-[200px] group-[.open]:mt-4 group-[.open]:opacity-100">
                    Our tournament schedule is regularly updated on our social media platforms. Follow us on Instagram and Twitter to catch all the live action.
                </div>
            </div>

            <!-- FAQ 4 -->
            <div class="faq-item glass-card-sm p-6 cursor-pointer group">
                <div class="faq-question flex justify-between items-center font-bold text-lg">
                    <span>Do you offer internships or jobs?</span>
                    <i class="fas fa-chevron-down text-gray-mid transition-transform group-[.open]:rotate-180"></i>
                </div>
                <div class="faq-answer text-gray-mid text-sm mt-0 max-h-0 overflow-hidden transition-all duration-300 opacity-0 group-[.open]:max-h-[200px] group-[.open]:mt-4 group-[.open]:opacity-100">
                    Yes! We are always looking for talented individuals in management, media, and design. Select "Business" or "Media" and send us your resume and portfolio.
                </div>
            </div>

            <!-- FAQ 5 -->
            <div class="faq-item glass-card-sm p-6 cursor-pointer group">
                <div class="faq-question flex justify-between items-center font-bold text-lg">
                    <span>How do I track my store order?</span>
                    <i class="fas fa-chevron-down text-gray-mid transition-transform group-[.open]:rotate-180"></i>
                </div>
                <div class="faq-answer text-gray-mid text-sm mt-0 max-h-0 overflow-hidden transition-all duration-300 opacity-0 group-[.open]:max-h-[200px] group-[.open]:mt-4 group-[.open]:opacity-100">
                    You can track your order using the link provided in your confirmation email, or by visiting our <a href="<?= BASE_URL ?>/order-tracking" class="text-gold hover:underline">Order Tracking</a> page.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT JS -->
<?php $extra_scripts = "
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('contact-form');
    const select = document.getElementById('department-select');
    const deptBtns = document.querySelectorAll('.dept-quick-btn');
    const submitBtn = document.getElementById('contact-submit-btn');

    // Quick select buttons
    deptBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            deptBtns.forEach(b => {
                b.classList.remove('border-gold', 'text-gold');
                b.classList.add('text-gray-mid');
            });
            btn.classList.remove('text-gray-mid');
            btn.classList.add('border-gold', 'text-gold');
            
            select.value = btn.dataset.dept;
        });
    });

    // Sync select back to buttons
    select.addEventListener('change', () => {
        deptBtns.forEach(btn => {
            if(btn.dataset.dept === select.value) {
                btn.classList.remove('text-gray-mid');
                btn.classList.add('border-gold', 'text-gold');
            } else {
                btn.classList.remove('border-gold', 'text-gold');
                btn.classList.add('text-gray-mid');
            }
        });
    });

    // Form submission
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const origText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class=\"fas fa-spinner fa-spin mr-2\"></i> Sending...';
        submitBtn.disabled = true;

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        try {
            const basePath = document.querySelector('meta[name=\"base-url\"]')?.content || '';
            const res = await fetch(basePath + '/api/contact.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            
            const result = await res.json();
            
            if (result.success) {
                TGToast.show(result.message, 'success', 5000);
                form.reset();
            } else {
                TGToast.show(result.message || 'Error sending message.', 'error');
            }
        } catch (err) {
            TGToast.show('Network error. Please try again.', 'error');
        } finally {
            submitBtn.innerHTML = origText;
            submitBtn.disabled = false;
        }
    });
});
</script>
"; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
