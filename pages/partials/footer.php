    </main>
    
    <footer>
        <div class="container">
            <h2><?php echo htmlspecialchars(APP_NAME); ?> - Situs bokep terbaru dan terlengkap.</h2>
            <p>
                <?php echo htmlspecialchars(APP_NAME); ?> adalah situs bokep indo, bokep jepang, bokep viral terlengkap dan terupdate setiap hari. Streaming dan download video bokep, video mesum, bokep viral dengan kualitas HD gratis. Update terbaru setiap hari.
            </p>
            <ul>
                <li>Video Bokep Indo HD Terbaru</li>
                <li>Nonton & Download Gratis</li>
                <li>Koleksi Terlengkap Update Harian</li>
                <li>Video Viral Indonesia</li>
                <li>Streaming Lancar Tanpa Buffering</li>
                <li>Semua Video Kualitas HD</li>
                <li>Bokep Indo Terpilih</li>
                <li>100% Gratis</li>
            </ul>
            <div class="footer-copyright">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?> All rights reserved</p>
            </div>
        </div>
    </footer>
    
    <!-- POPUP CHANNEL TELEGRAM -->
    <a href="https://t.me/nama_channel_anda" target="_blank" class="telegram-popup">
        <span>Channel Telegram</span>
        <div class="telegram-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 2L11 13"></path>
                <path d="M22 2L15 22L11 13L2 9L22 2z"></path>
            </svg>
        </div>
    </a>

    <!-- JavaScript untuk Hamburger Menu -->
    <script>
        const menuButton = document.getElementById('mobile-menu');
        const mainNav = document.getElementById('main-nav');

        menuButton.addEventListener('click', () => {
            mainNav.classList.toggle('active');
        });
    </script>
</body>
</html>
