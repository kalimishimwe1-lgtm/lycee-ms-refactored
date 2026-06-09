<?php
// includes/footer.php — Global footer with developer team
?>
<footer class="lycee-footer">
    <div class="lycee-footer-content">
        <div class="lycee-footer-section">
            <h4><i class="fas fa-graduation-cap"></i> Lycée de Muhura</h4>
            <p>Excellence in Education Since 2005</p>
            <p>Shaping tomorrow's leaders through quality education, discipline, and character development.</p>
        </div>

        <div class="lycee-footer-section">
            <h4><i class="fas fa-phone-alt"></i> Contact Us</h4>
            <p><i class="fas fa-phone"></i> +250 788 123 456</p>
            <p><i class="fas fa-phone-alt"></i> +250 785 987 654</p>
            <p><i class="fas fa-envelope"></i> info@lyceedemuhura.rw</p>
            <p><i class="fas fa-envelope"></i> admissions@lyceedemuhura.rw</p>
            <p><i class="fas fa-map-marker-alt"></i> Muhura Sector, Gicumbi District, Rwanda</p>
        </div>

        <div class="lycee-footer-section">
            <h4><i class="fas fa-link"></i> Quick Links</h4>
            <p><a href="<?= e(url('index.php')) ?>"><i class="fas fa-home"></i> Home</a></p>
            <p><a href="<?= e(url('register.php')) ?>"><i class="fas fa-user-plus"></i> Student Registration</a></p>
            <p><a href="<?= e(url('student-status.php')) ?>"><i class="fas fa-search"></i> Check Status</a></p>
            <p><a href="<?= e(url('about.php')) ?>"><i class="fas fa-info-circle"></i> About Us</a></p>
            <p><a href="<?= e(url('news.php')) ?>"><i class="fas fa-newspaper"></i> News & Updates</a></p>
            <p><a href="<?= e(url('admin/login.php')) ?>"><i class="fas fa-shield-halved"></i> Admin Login</a></p>
        </div>

        <div class="lycee-footer-section">
            <h4><i class="fas fa-code"></i> Development Team</h4>
            <div class="lycee-dev-team">
                <div class="lycee-dev-member">
                    <span class="lycee-dev-avatar">JP</span>
                    <div>
                        <strong>MANIRAKIZA Jean Pierre</strong>
                        <small>Lead Full-Stack Developer</small>
                    </div>
                </div>
                <div class="lycee-dev-member">
                    <span class="lycee-dev-avatar">G</span>
                    <div>
                        <strong>NIYIREMA Gabby</strong>
                        <small>UI/UX Designer &amp; Frontend Engineer</small>
                    </div>
                </div>
                <div class="lycee-dev-member">
                    <span class="lycee-dev-avatar">E</span>
                    <div>
                        <strong>ISUBIRIZIGIHE Elissa</strong>
                        <small>Database Administrator &amp; Backend Developer</small>
                    </div>
                </div>
                <div class="lycee-dev-member">
                    <span class="lycee-dev-avatar">F</span>
                    <div>
                        <strong>UMUTESIWASE Francine</strong>
                        <small>QA Engineer &amp; Security Analyst</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="lycee-footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> Lycée de Muhura. All rights reserved. | Built with <i class="fas fa-heart" style="color:#e74c3c;animation:heartbeat 1.5s ease infinite"></i> for Education</p>
        <p><small>Lycée SMS System v3.1 | Powered by PHP &amp; MySQL</small></p>
    </div>
</footer>

<style>
.lycee-footer {
    background: rgba(10,10,10,0.97);
    border-top: 2px solid rgba(201,168,76,0.25);
    padding: 3rem 2rem 1rem;
    margin-top: 4rem;
    color: #8a8578;
    font-family: 'DM Sans', sans-serif;
}
.lycee-footer-content {
    max-width: 1200px; margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 2rem;
}
.lycee-footer-section h4 {
    font-family: 'Playfair Display', serif;
    margin-bottom: 1.2rem; color: #c9a84c; font-size: 1rem;
}
.lycee-footer-section p { margin-bottom: 0.55rem; font-size: 0.85rem; }
.lycee-footer-section a { color: #8a8578; text-decoration: none; transition: color 0.2s; }
.lycee-footer-section a:hover { color: #c9a84c; }
.lycee-dev-team { display: flex; flex-direction: column; gap: 0.85rem; }
.lycee-dev-member {
    display: flex; align-items: center; gap: 10px;
}
.lycee-dev-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: linear-gradient(135deg, #c9a84c, #b8922e);
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 0.75rem; color: #0a0a0a;
    flex-shrink: 0;
}
.lycee-dev-member strong {
    display: block; font-size: 0.8rem; color: #f0ece4; line-height: 1.3;
}
.lycee-dev-member small {
    display: block; font-size: 0.72rem; color: #8a8578; line-height: 1.3;
}
.lycee-footer-bottom {
    text-align: center; padding-top: 2rem; margin-top: 2rem;
    border-top: 1px solid rgba(201,168,76,0.18);
    font-size: 0.8rem; color: #8a8578;
}
@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}
@media (max-width: 768px) {
    .lycee-footer-content { grid-template-columns: 1fr; text-align: center; }
    .lycee-dev-member { flex-direction: column; align-items: center; text-align: center; }
}
</style>
