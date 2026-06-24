<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система порівняльного аналізу ПЗ</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="admin.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="script.js"></script>
</head>
<body>

    <header>
        <div class="container header-main">
            <div class="header-main-text">
                <h1>Аналіз та порівняння програмних рішень</h1>
                <p>Оберіть категорію та два додатки для порівняння їх техніко-економічних показників</p>
            </div>
            <a href="admin_login.php" class="btn-admin-header">
                <span class="btn-admin-header-icon"></span>
                <span>Адмін-<br>панель</span>
            </a>
        </div>
    </header>

    <main class="container">
        <section class="selection-panel">
            <form id="compareForm">
                <div class="form-group">
                    <label for="categorySelect">Крок 1: Оберіть категорію ПЗ</label>
                    <select id="categorySelect" name="category_id" required>
                        <option value="" disabled selected>-- Виберіть категорію --</option>
                        <option value="1">Офісне ПЗ</option>
                        <option value="2">Інструменти розробки ПЗ</option>
                        <option value="3">Бухгалтерські системи</option>
                        <option value="4">Графічні редактори</option>
                        <option value="5">CAD / Інженерне ПЗ</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group half-width">
                        <label for="software1Select">Крок 2: Перша програма</label>
                        <div class="select-with-logo">
                            <img id="logo1" src="" alt="" class="dropdown-logo hidden">
                            <select id="software1Select" name="software1_id" disabled required>
                                <option value="" disabled selected>-- Спочатку оберіть категорію --</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group half-width">
                        <label for="software2Select">Крок 3: Друга програма</label>
                        <div class="select-with-logo">
                            <img id="logo2" src="" alt="" class="dropdown-logo hidden">
                            <select id="software2Select" name="software2_id" disabled required>
                                <option value="" disabled selected>-- Спочатку оберіть категорію --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" id="compareBtn" class="btn-submit" disabled>Порівняти ПЗ</button>
            </form>
        </section>

        <section id="resultsPanel" class="results-panel hidden">
            <h2>Результати порівняння</h2>
            
            <div id="analysisSummary" class="analysis-summary"></div>

            <div class="table-responsive">
                <table id="comparisonTable" class="compare-table"></table>
            </div>

            <div class="charts-grid">
                <div class="chart-container">
                    <canvas id="hardwareChart" height="250"></canvas>
                </div>
                <div class="chart-container">
                    <canvas id="priceChart" height="250"></canvas>
                </div>
                <div class="chart-container">
                    <canvas id="ratingChart" height="250"></canvas>
                </div>
                <div class="chart-container">
                    <canvas id="learningChart" height="250"></canvas>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p style="color: #fff;">&copy; 2026 Розробка автоматизованої системи порівняльного аналізу ПЗ. Кваліфікаційна робота.</p>
        </div>
    </footer>

</body>
</html>
