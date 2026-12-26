    </main> <!-- Close the main tag opened in navbar.php -->
    <footer class="footer-glass mt-auto py-5 border-top border-secondary border-opacity-10" style="background-color: #0b0f19;">
        <div class="container">
            <div class="row g-4 justify-content-between">
                <div class="col-md-4">
                    <h6 class="text-white fw-bold d-flex align-items-center gap-2 mb-3">
                        <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="YummyGo Logo" style="width: 24px; height: 24px; object-fit: contain; border-radius: 50%;"> YummyGo
                    </h6>
                    <p class="small text-secondary">A smart digital ecosystem designed to minimize counter queue waiting times, streamline order distribution, and prioritize priority pickup times.</p>
                </div>
                <div class="col-md-2 col-6">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase tracking-wider">Quick Links</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="<?php echo BASE_URL; ?>index.php" class="text-secondary hover-primary">Home Portal</a></li>
                        <li><a href="<?php echo BASE_URL; ?>display.php" class="text-secondary hover-primary">Live Display Board</a></li>
                    </ul>
                </div>
                <div class="col-md-2 col-6">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase tracking-wider">Help & Support</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="#" class="text-secondary hover-primary">Canteen Helpdesk</a></li>
                        <li><a href="#" class="text-secondary hover-primary">Support Tickets</a></li>
                        <li><a href="#" class="text-secondary hover-primary">Refund Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase tracking-wider">Legal & Contact</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small text-secondary">
                        <li>Email: <a href="mailto:support@college.edu" class="text-secondary hover-primary">support@college.edu</a></li>
                        <li><a href="#" class="text-secondary hover-primary">Terms of Service</a></li>
                        <li><a href="#" class="text-secondary hover-primary">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-top border-secondary border-opacity-10 mt-4 pt-3 text-center text-secondary small">
                &copy; <?php echo date('Y'); ?> College Canteen. All rights reserved.
            </div>
        </div>
    </footer>
    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <!-- Core Helper JS -->
    <script src="<?php echo BASE_URL; ?>assets/js/app.js?v=1.5"></script>
</body>
</html>

