<?php
/**
 * Footer Include File
 * SkillCraft - Personal Skill Development Platform
 */
?>
    </main>
    <!-- Main Content Container Ends -->

    <!-- Footer Section -->
    <footer class="footer-custom mt-auto">
        <div class="container text-center">
            <div class="row align-items-center">
                <div class="col-md-6 text-md-start mb-2 mb-md-0">
                    <p class="mb-0 fw-bold fs-6 text-primary">SkillCraft</p>
                    <small class="text-muted">Personal Skill Development Platform — Intelligent Skill Acquisition Engine</small>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="index.php" class="text-muted me-3">Home</a>
                    <a href="choose-skill.php" class="text-muted me-3">Choose Skill</a>
                    <a href="verify.php" class="text-muted me-3"><i class="fa-solid fa-shield-halved me-1 text-success"></i> Verify Credential</a>
                    <a href="dashboard.php" class="text-muted">Dashboard</a>
                </div>
            </div>
            <hr class="my-3 opacity-25">
            <p class="mb-0 small text-muted">&copy; <?php echo date('Y'); ?> SkillCraft. All rights reserved. Built for structured learning and professional mastery.</p>
        </div>
    </footer>

    <!-- Global AI Neural Synthesizer Generation Overlay Modal -->
    <div id="aiSynthesizerOverlay" class="ai-synthesizer-overlay d-none" aria-live="assertive" role="dialog" aria-modal="true">
        <div class="ai-synthesizer-backdrop"></div>
        <div class="ai-synthesizer-card text-center">
            <!-- Pulsing AI Brain Squircle & Orbital Ring -->
            <div class="ai-core-container mx-auto mb-3">
                <div class="ai-core-pulse"></div>
                <div class="ai-core-orbit"></div>
                <div class="ai-core-icon">
                    <i class="fa-solid fa-brain" id="aiSynthesizerIcon"></i>
                </div>
            </div>

            <!-- Title & Subtitle -->
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 mb-2">
                <i class="fa-solid fa-wand-magic-sparkles me-1 text-warning"></i> SkillCraft Intelligence Engine
            </span>
            <h4 class="fw-bold mb-2 text-white" id="aiSynthesizerTitle">Synthesizing Adaptive Roadmap</h4>
            
            <!-- Animated Progress Ticker -->
            <div class="ai-ticker-box mb-3 p-2.5 rounded-3">
                <span class="ai-ticker-dot"></span>
                <span id="aiSynthesizerStepText" class="fw-semibold text-cyan small" style="color: #38bdf8 !important;">Analyzing candidate competency tier...</span>
            </div>

            <!-- Progress Bar -->
            <div class="progress mb-2" style="height: 6px; background: rgba(255, 255, 255, 0.12);">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="aiSynthesizerProgressBar" style="width: 25%;"></div>
            </div>
            
            <small class="text-white-50 d-block" id="aiSynthesizerSubtext" style="font-size: 0.75rem;">
                Querying Google Gemini AI models & curating accredited resources...
            </small>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Chart.js CDN for Progress Charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom Application JS -->
    <script src="assets/js/app.js"></script>

    <!-- Global AI Synthesizer Controller Script -->
    <script>
    window.showAiSynthesizer = function(options) {
        const overlay = document.getElementById('aiSynthesizerOverlay');
        if (!overlay) return;
        
        const titleEl = document.getElementById('aiSynthesizerTitle');
        const stepTextEl = document.getElementById('aiSynthesizerStepText');
        const subtextEl = document.getElementById('aiSynthesizerSubtext');
        const iconEl = document.getElementById('aiSynthesizerIcon');
        const progressEl = document.getElementById('aiSynthesizerProgressBar');

        const defaultSteps = [
            "Analyzing candidate competency tier & diagnostic inputs...",
            "Connecting to Google Gemini AI Engine...",
            "Synthesizing 4-stage sequential learning milestones...",
            "Curating verified video masterclasses & documentation...",
            "Finalizing your individualized curriculum track..."
        ];

        const steps = (options && options.steps && options.steps.length) ? options.steps : defaultSteps;
        if (titleEl && options && options.title) titleEl.textContent = options.title;
        if (subtextEl && options && options.subtext) subtextEl.textContent = options.subtext;
        if (iconEl && options && options.icon) iconEl.className = options.icon;

        overlay.classList.remove('d-none');
        
        let stepIndex = 0;
        if (stepTextEl) stepTextEl.textContent = steps[0];
        if (progressEl) progressEl.style.width = '20%';

        const ticker = setInterval(function() {
            stepIndex++;
            if (stepIndex < steps.length) {
                if (stepTextEl) stepTextEl.textContent = steps[stepIndex];
                if (progressEl) progressEl.style.width = Math.min(95, Math.round((stepIndex + 1) * (100 / steps.length))) + '%';
            } else {
                clearInterval(ticker);
            }
        }, 650);
    };
    </script>

    <?php 
    // Render Sandbox Controller if logged in as demo@skillcraft.com
    require_once __DIR__ . '/demo-controller.php';
    renderDemoToolbar();
    ?>
</body>
</html>
