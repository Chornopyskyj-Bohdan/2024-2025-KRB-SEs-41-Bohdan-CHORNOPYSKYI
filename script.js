document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('categorySelect');
    const software1Select = document.getElementById('software1Select');
    const software2Select = document.getElementById('software2Select');
    const compareBtn = document.getElementById('compareBtn');

    function checkSelections() {
        const val1 = software1Select.value;
        const val2 = software2Select.value;
        
        if (val1 && val2 && val1 !== val2) {
            compareBtn.disabled = false;
            compareBtn.title = '';
        } else if (val1 && val2 && val1 === val2) {
            compareBtn.disabled = true;
            compareBtn.title = '⚠️ Оберіть дві різні програми';
        } else {
            compareBtn.disabled = true;
            compareBtn.title = '⚠️ Виберіть обидві програми';
        }
    }

    categorySelect.addEventListener('change', function() {
        const categoryId = this.value;

        software1Select.disabled = true;
        software2Select.disabled = true;
        compareBtn.disabled = true;

        software1Select.innerHTML = '<option value="" disabled selected>Завантаження...</option>';
        software2Select.innerHTML = '<option value="" disabled selected>Завантаження...</option>';

        fetch(`get_software.php?category_id=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                let optionsHtml = '<option value="" disabled selected>-- Оберіть програму --</option>';
                
                data.forEach(item => {
                    optionsHtml += `<option value="${item.id}" data-logo="${item.logo_url}">${item.name}</option>`;
                });

                software1Select.innerHTML = optionsHtml;
                software2Select.innerHTML = optionsHtml;

                software1Select.disabled = false;
                software2Select.disabled = false;
            })
            .catch(error => {
                console.error('Помилка завантаження даних:', error);
                software1Select.innerHTML = '<option value="" disabled>Помилка завантаження</option>';
                software2Select.innerHTML = '<option value="" disabled>Помилка завантаження</option>';
            });
    });

    function updateDropdownLogo(selectElement, logoImgId) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        const logoUrl = selectedOption.getAttribute('data-logo');
        const logoImg = document.getElementById(logoImgId);

        if (logoUrl && logoUrl !== 'null' && logoUrl !== '') {
            logoImg.src = logoUrl;
            logoImg.classList.remove('hidden');
        } else {
            logoImg.classList.add('hidden');
        }
    }

    software1Select.addEventListener('change', function() {
        checkSelections();
        updateDropdownLogo(this, 'logo1');
    });

    software2Select.addEventListener('change', function() {
        checkSelections();
        updateDropdownLogo(this, 'logo2');
    });
    
    const compareForm = document.getElementById('compareForm');
    const resultsPanel = document.getElementById('resultsPanel');
    const comparisonTable = document.getElementById('comparisonTable');
    
    let hardwareChart = null; 
    let priceChart = null;
    let ratingChart = null;
    let learningChart = null;

    // ── ОБРОБКА ЗМІНИ РОЗМІРУ ВІКНА ───────────────────────
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            if (hardwareChart || priceChart || ratingChart || learningChart) {
                // Перебудовуємо діаграми при зміні розміру
                if (hardwareChart) hardwareChart.resize();
                if (priceChart) priceChart.resize();
                if (ratingChart) ratingChart.resize();
                if (learningChart) learningChart.resize();
            }
        }, 250);
    });

    compareForm.addEventListener('submit', function(e) {
        e.preventDefault(); 
        
        const id1 = software1Select.value;
        const id2 = software2Select.value;

        const originalBtnText = compareBtn.innerText;
        compareBtn.innerText = 'Аналізую...';
        compareBtn.disabled = true;

        fetch(`compare.php?id1=${id1}&id2=${id2}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Помилка: ' + data.error);
                    return;
                }
                
                renderResults(data.software1, data.software2);
                
                resultsPanel.classList.remove('hidden');
                compareBtn.innerText = originalBtnText;
                checkSelections();
                resultsPanel.scrollIntoView({ behavior: 'smooth' });
            })
            .catch(error => {
                console.error('Помилка порівняння:', error);
                compareBtn.innerText = originalBtnText;
                checkSelections();
            });
    });

    function getChartLayout() {
        const width = window.innerWidth;
        if (width >= 1200) {
            return { columns: 2, maxHeight: 400 }; 
        } else if (width >= 768) {
            return { columns: 2, maxHeight: 350 };
        } else if (width >= 480) {
            return { columns: 1, maxHeight: 300 };
        } else {
            return { columns: 1, maxHeight: 250 };
        }
    }

    function renderResults(sw1, sw2) {
        // Форматування даних
        const trial1 = sw1.trial_available ? `✅ Так (${sw1.trial_days} днів)` : '❌ Ні';
        const trial2 = sw2.trial_available ? `✅ Так (${sw2.trial_days} днів)` : '❌ Ні';

        const priceBase1 = sw1.price_model === 'free' ? 'Безкоштовно' : `$${sw1.price_base}`;
        const priceBase2 = sw2.price_model === 'free' ? 'Безкоштовно' : `$${sw2.price_base}`;
        const priceBus1 = (sw1.price_business > 0) ? `$${sw1.price_business}` : '-';
        const priceBus2 = (sw2.price_business > 0) ? `$${sw2.price_business}` : '-';

        const ram1 = parseFloat(sw1.min_ram_gb) || 0;
        const ram2 = parseFloat(sw2.min_ram_gb) || 0;
        const storage1 = parseFloat(sw1.storage_gb) || 0;
        const storage2 = parseFloat(sw2.storage_gb) || 0;
        const learn1 = parseFloat(sw1.learning_time_h) || 0;
        const learn2 = parseFloat(sw2.learning_time_h) || 0;
        
        const numPriceBase1 = sw1.price_model === 'free' ? 0 : parseFloat(sw1.price_base) || 0;
        const numPriceBase2 = sw2.price_model === 'free' ? 0 : parseFloat(sw2.price_base) || 0;
        const numPriceBus1 = parseFloat(sw1.price_business) || 0;
        const numPriceBus2 = parseFloat(sw2.price_business) || 0;

        const trialDays1 = sw1.trial_available ? parseInt(sw1.trial_days) || 0 : 0;
        const trialDays2 = sw2.trial_available ? parseInt(sw2.trial_days) || 0 : 0;

        const formatsCount1 = sw1.data_formats ? sw1.data_formats.split(',').length : 0;
        const formatsCount2 = sw2.data_formats ? sw2.data_formats.split(',').length : 0;

        const rating1 = parseFloat(sw1.user_rating) || 0;
        const rating2 = parseFloat(sw2.user_rating) || 0;

        function getWinClass(val1, val2, lowerIsBetter = true) {
            if (val1 === val2) return ''; 
            if (lowerIsBetter) {
                return val1 < val2 ? 'winner-cell' : '';
            } else {
                return val1 > val2 ? 'winner-cell' : ''; 
            }
        }

        let classBus1 = '', classBus2 = '';
        if (numPriceBus1 > 0 && numPriceBus2 > 0) {
            classBus1 = getWinClass(numPriceBus1, numPriceBus2, true);
            classBus2 = getWinClass(numPriceBus2, numPriceBus1, true);
        }

        const tableHTML = `
            <tr>
                <th>Показник</th>
                <th>
                    <div class="table-header-flex">
                        <img src="${sw1.logo_url}" alt="Лого ${sw1.name}" class="table-logo" onerror="this.style.display='none'">
                        <div class="table-header-info">
                            <span class="software-name">${sw1.name}</span>
                            <div class="rating-container">
                                <div class="stars" style="--rating: ${sw1.user_rating || 0};"></div>
                                <span class="rating-number">${sw1.user_rating || 0}/5</span>
                            </div>
                        </div>
                    </div>
                </th>
                <th>
                    <div class="table-header-flex">
                        <img src="${sw2.logo_url}" alt="Лого ${sw2.name}" class="table-logo" onerror="this.style.display='none'">
                        <div class="table-header-info">
                            <span class="software-name">${sw2.name}</span>
                            <div class="rating-container">
                                <div class="stars" style="--rating: ${sw2.user_rating || 0};"></div>
                                <span class="rating-number">${sw2.user_rating || 0}/5</span>
                            </div>
                        </div>
                    </div>
                </th>
            </tr>
            <tr>
                <td><strong>Мінімальний процесор</strong></td>
                <td>${sw1.min_cpu}</td>
                <td>${sw2.min_cpu}</td>
            </tr>
            <tr>
                <td><strong>Мінімальна ОЗП (ГБ)</strong></td>
                <td class="${getWinClass(ram1, ram2, true)}">${sw1.min_ram_gb}</td>
                <td class="${getWinClass(ram2, ram1, true)}">${sw2.min_ram_gb}</td>
            </tr>
            <tr>
                <td><strong>Місце на диску (ГБ)</strong></td>
                <td class="${getWinClass(storage1, storage2, true)}">${sw1.storage_gb}</td>
                <td class="${getWinClass(storage2, storage1, true)}">${sw2.storage_gb}</td>
            </tr>
            <tr>
                <td><strong>Підтримувані ОС</strong></td>
                <td>${sw1.supported_os}</td>
                <td>${sw2.supported_os}</td>
            </tr>
            <tr>
                <td><strong>Формати даних</strong></td>
                <td class="${getWinClass(formatsCount1, formatsCount2, false)}">${sw1.data_formats}</td>
                <td class="${getWinClass(formatsCount2, formatsCount1, false)}">${sw2.data_formats}</td>
            </tr>
            <tr>
                <td><strong>Модель оплати</strong></td>
                <td>${sw1.price_model}</td>
                <td>${sw2.price_model}</td>
            </tr>
            <tr>
                <td><strong>Базова ціна</strong></td>
                <td class="${getWinClass(numPriceBase1, numPriceBase2, true)}">${priceBase1}</td>
                <td class="${getWinClass(numPriceBase2, numPriceBase1, true)}">${priceBase2}</td>
            </tr>
            <tr>
                <td><strong>Бізнес-ліцензія</strong></td>
                <td class="${classBus1}">${priceBus1}</td>
                <td class="${classBus2}">${priceBus2}</td>
            </tr>
            <tr>
                <td><strong>Час на освоєння (год)</strong></td>
                <td class="${getWinClass(learn1, learn2, true)}">${sw1.learning_time_h}</td>
                <td class="${getWinClass(learn2, learn1, true)}">${sw2.learning_time_h}</td>
            </tr>
            <tr>
                <td><strong>Пробна версія (дні)</strong></td>
                <td class="${getWinClass(trialDays1, trialDays2, false)}">${trial1}</td>
                <td class="${getWinClass(trialDays2, trialDays1, false)}">${trial2}</td>
            </tr>
            <tr>
                <td><strong>Офіційний сайт</strong></td>
                <td><a href="${sw1.website_url}" target="_blank">Перейти на сайт</a></td>
                <td><a href="${sw2.website_url}" target="_blank">Перейти на сайт</a></td>
            </tr>
        `;
        comparisonTable.innerHTML = tableHTML;

        // === ГЕНЕРУЄМО РОЗУМНИЙ ТЕКСТОВИЙ ВИСНОВОК ===
        const analysisSummary = document.getElementById('analysisSummary');
        let analysisText = "<h3 style='margin-bottom: 10px; color: #2c3e50;'> Експертний висновок:</h3><ul class='analysis-list'>";

        // 1. АНАЛІЗ ЦІНИ
        let priceText = "";
        if (numPriceBase1 === 0 && numPriceBase2 === 0) {
            priceText = "Обидві програми є абсолютно безкоштовними. Ваш вибір має базуватися виключно на зручності інтерфейсу та необхідних інструментах.";
        } else if (numPriceBase1 === 0) {
            priceText = `<strong>${sw1.name}</strong> є кращим вибором для економії бюджету, оскільки програма безкоштовна. Натомість за <strong>${sw2.name}</strong> доведеться заплатити $${numPriceBase2}.`;
        } else if (numPriceBase2 === 0) {
            priceText = `<strong>${sw2.name}</strong> є кращим вибором для економії бюджету, оскільки програма безкоштовна. Натомість за <strong>${sw1.name}</strong> доведеться заплатити $${numPriceBase1}.`;
        } else {
            const model1 = sw1.price_model.toLowerCase();
            const model2 = sw2.price_model.toLowerCase();
            
            const isSub1 = model1.includes('subscription') || model1.includes('підписк') || model1.includes('місяц');
            const isOneTime1 = model1.includes('paid') || model1.includes('разов') || model1.includes('назавжди');
            const isSub2 = model2.includes('subscription') || model2.includes('підписк') || model2.includes('місяц');
            const isOneTime2 = model2.includes('paid') || model2.includes('разов') || model2.includes('назавжди');

            if (isSub1 && isOneTime2 && numPriceBase1 > 0) {
                let months = Math.ceil(numPriceBase2 / numPriceBase1);
                priceText = `На перший погляд <strong>${sw1.name}</strong> здається дешевшою ($${numPriceBase1}), але це підписка. Разова покупка ліцензії <strong>${sw2.name}</strong> за $${numPriceBase2} повністю окупиться приблизно через <strong>${months} місяців</strong> використання.`;
            } else if (isSub2 && isOneTime1 && numPriceBase2 > 0) {
                let months = Math.ceil(numPriceBase1 / numPriceBase2);
                priceText = `На перший погляд <strong>${sw2.name}</strong> здається дешевшою ($${numPriceBase2}), але це підписка. Разова покупка ліцензії <strong>${sw1.name}</strong> за $${numPriceBase1} повністю окупиться приблизно через <strong>${months} місяців</strong> використання.`;
            } else {
                if (numPriceBase1 < numPriceBase2) {
                    priceText = `<strong>${sw1.name}</strong> є вигіднішою ($${numPriceBase1}) порівняно з <strong>${sw2.name}</strong> ($${numPriceBase2}), що дозволить зекономити кошти.`;
                } else if (numPriceBase2 < numPriceBase1) {
                    priceText = `<strong>${sw2.name}</strong> є вигіднішою ($${numPriceBase2}) порівняно з <strong>${sw1.name}</strong> ($${numPriceBase1}), що дозволить зекономити кошти.`;
                } else {
                    priceText = `Обидві програми знаходяться в однаковій ціновій категорії ($${numPriceBase1}).`;
                }
            }
        }
        analysisText += `<li><strong> Вартість:</strong> ${priceText}</li>`;

        // 2. АНАЛІЗ ОС ТА УНІВЕРСАЛЬНОСТІ
        const os1 = (sw1.supported_os || '').toLowerCase();
        const os2 = (sw2.supported_os || '').toLowerCase();
        const isWeb1 = os1.includes('web') || os1.includes('веб') || os1.includes('браузер');
        const isWeb2 = os2.includes('web') || os2.includes('веб') || os2.includes('браузер');
        
        let osText = "";
        if (isWeb1 && !isWeb2) {
            osText = `<strong>${sw1.name}</strong> є більш універсальним рішенням щодо платформ, оскільки має Web-версію (дозволяє працювати через браузер на будь-якій ОС без прив'язки до комп'ютера).`;
        } else if (!isWeb1 && isWeb2) {
            osText = `<strong>${sw2.name}</strong> є більш універсальним рішенням щодо платформ, оскільки має Web-версію (дозволяє працювати через браузер на будь-якій ОС без прив'язки до комп'ютера).`;
        } else if (isWeb1 && isWeb2) {
            osText = `Обидві програми є максимально мобільними та універсальними, оскільки підтримують роботу через Web-браузер.`;
        } else {
            osText = `Обидві програми вимагають класичного встановлення на комп'ютер. Зверніть увагу на сумісність з вашою поточною операційною системою.`;
        }
        analysisText += `<li><strong> Платформи та доступність:</strong> ${osText}</li>`;

        // 3. АНАЛІЗ ЧАСУ НА ОСВОЄННЯ
        let learnText = "";
        if (learn1 < learn2) {
            learnText = `<strong>${sw1.name}</strong> є значно простішою в опануванні (приблизно ${learn1} год. на вивчення проти ${learn2} год. у конкурента), що дозволить швидше впровадити її в робочий процес вашої команди.`;
        } else if (learn2 < learn1) {
            learnText = `<strong>${sw2.name}</strong> є значно простішою в опануванні (приблизно ${learn2} год. на вивчення проти ${learn1} год. у конкурента), що дозволить швидше впровадити її в робочий процес вашої команди.`;
        } else {
            learnText = `Обидві програми мають приблизно однаковий поріг входження та час на освоєння (${learn1} год.).`;
        }
        analysisText += `<li><strong> Час на освоєння:</strong> ${learnText}</li>`;

        // 4. АНАЛІЗ ФОРМАТІВ ДАНИХ
        let formatsText = "";
        if (formatsCount1 > formatsCount2) {
            formatsText = `Щодо інтеграції та сумісності беззаперечно виграє <strong>${sw1.name}</strong>, оскільки вона підтримує більшу кількість форматів даних (${formatsCount1} форматів проти ${formatsCount2}).`;
        } else if (formatsCount2 > formatsCount1) {
            formatsText = `Щодо інтеграції та сумісності беззаперечно виграє <strong>${sw2.name}</strong>, оскільки вона підтримує більшу кiлькість форматів даних (${formatsCount2} форматів проти ${formatsCount1}).`;
        } else {
            formatsText = `Обидві програми підтримують однакову кількість форматів даних (${formatsCount1}), тому мають схожі можливості для інтеграції з іншими системами.`;
        }
        analysisText += `<li><strong> Робота з даними:</strong> ${formatsText}</li>`;

        // 5. АНАЛІЗ РЕЙТИНГУ
        let ratingText = "";
        if (rating1 > rating2) {
            ratingText = `<strong>${sw1.name}</strong> отримала вищу оцінку від користувачів (⭐ ${rating1}/5 проти ⭐ ${rating2}/5), що свідчить про більшу задоволеність користувачів.`;
        } else if (rating2 > rating1) {
            ratingText = `<strong>${sw2.name}</strong> отримала вищу оцінку від користувачів (⭐ ${rating2}/5 проти ⭐ ${rating1}/5), що свідчить про більшу задоволеність користувачів.`;
        } else {
            ratingText = `Обидві програми мають однакові оцінки від користувачів (⭐ ${rating1}/5).`;
        }
        analysisText += `<li><strong>⭐ Користувацькі оцінки:</strong> ${ratingText}</li>`;

        analysisText += "</ul>";
        analysisSummary.innerHTML = analysisText;

        // Глобальне налаштування шрифту для графіків
        Chart.defaults.font.family = "'Nunito', sans-serif";
        Chart.defaults.color = '#64748b';
        Chart.defaults.responsive = true;
        Chart.defaults.maintainAspectRatio = true;

        // Отримуємо налаштування макету залежно від розміру екрану
        const layout = getChartLayout();

        // Оновлюємо сітку графіків
        const chartsGrid = document.querySelector('.charts-grid');
        chartsGrid.style.gridTemplateColumns = layout.columns === 2 ? 'repeat(2, 1fr)' : '1fr';

        // === БУДУЄМО ГРАФІК 1: АПАРАТНІ ВИМОГИ ===
        const ctxHW = document.getElementById('hardwareChart').getContext('2d');
        if (hardwareChart) hardwareChart.destroy();

        hardwareChart = new Chart(ctxHW, {
            type: 'bar',
            data: {
                labels: ['ОЗП (ГБ)', 'Місце на диску (ГБ)'],
                datasets: [
                    {
                        label: sw1.name,
                        data: [sw1.min_ram_gb, sw1.storage_gb],
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderColor: 'rgba(99, 102, 241, 1)',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: sw2.name,
                        data: [sw2.min_ram_gb, sw2.storage_gb],
                        backgroundColor: 'rgba(168, 85, 247, 0.85)',
                        borderColor: 'rgba(168, 85, 247, 1)',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: window.innerWidth < 480 ? 'y' : 'x',
                scales: {
                    y: { beginAtZero: true, grid: { color: '#e2e8f0'}, ticks: { font: { size: window.innerWidth < 480 ? 10 : 12 }}},
                    x: { grid: { display: false}, ticks: { font: { size: window.innerWidth < 480 ? 10 : 12 }}}
                },
                plugins: {
                    legend: { labels: { font: { size: window.innerWidth < 480 ? 10 : 12 }, padding: 10 }},
                    title: {
                        display: true,
                        text: 'Апаратні вимоги',
                        font: { size: window.innerWidth < 480 ? 14 : 18, weight: '800' },
                        color: '#1e1b4b',
                        padding: { bottom: 15 }
                    }
                }
            }
        });

        // === БУДУЄМО ГРАФІК 2: ЦІНОВА ПОЛІТИКА ===
        const ctxPrice = document.getElementById('priceChart').getContext('2d');
        if (priceChart) priceChart.destroy();

        priceChart = new Chart(ctxPrice, {
            type: 'bar',
            data: {
                labels: ['Базова ціна ($)', 'Бізнес-ліцензія ($)'],
                datasets: [
                    {
                        label: sw1.name,
                        data: [numPriceBase1, numPriceBus1],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: sw2.name,
                        data: [numPriceBase2, numPriceBus2],
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderColor: 'rgba(245, 158, 11, 1)',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: window.innerWidth < 480 ? 'y' : 'x',
                scales: {
                    y: { beginAtZero: true, grid: { color: '#e2e8f0'}, ticks: { font: { size: window.innerWidth < 480 ? 10 : 12 }}},
                    x: { grid: { display: false}, ticks: { font: { size: window.innerWidth < 480 ? 10 : 12 }}}
                },
                plugins: {
                    legend: { labels: { font: { size: window.innerWidth < 480 ? 10 : 12 }, padding: 10 }},
                    title: {
                        display: true,
                        text: 'Порівняння вартості',
                        font: { size: window.innerWidth < 480 ? 14 : 18, weight: '800' },
                        color: '#1e1b4b',
                        padding: { bottom: 15 }
                    }
                }
            }
        });

        // === БУДУЄМО ГРАФІК 3: РЕЙТИНГ КОРИСТУВАЧІВ (РАДАРНА ДІАГРАМА) ===
        const ctxRating = document.getElementById('ratingChart').getContext('2d');
        if (ratingChart) ratingChart.destroy();

        ratingChart = new Chart(ctxRating, {
            type: 'radar',
            data: {
                labels: ['Рейтинг'],
                datasets: [
                    {
                        label: sw1.name,
                        data: [rating1],
                        borderColor: 'rgba(99, 102, 241, 1)',
                        backgroundColor: 'rgba(99, 102, 241, 0.2)',
                        borderWidth: 2,
                        pointBackgroundColor: 'rgba(99, 102, 241, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 6
                    },
                    {
                        label: sw2.name,
                        data: [rating2],
                        borderColor: 'rgba(168, 85, 247, 1)',
                        backgroundColor: 'rgba(168, 85, 247, 0.2)',
                        borderWidth: 2,
                        pointBackgroundColor: 'rgba(168, 85, 247, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 5,
                        ticks: { stepSize: 1, font: { size: window.innerWidth < 480 ? 9 : 11 }},
                        grid: { color: '#e2e8f0' }
                    }
                },
                plugins: {
                    legend: { labels: { font: { size: window.innerWidth < 480 ? 10 : 12 }, padding: 10 }},
                    title: {
                        display: true,
                        text: ' Рейтинг серед користувачів',
                        font: { size: window.innerWidth < 480 ? 14 : 18, weight: '800' },
                        color: '#1e1b4b',
                        padding: { bottom: 15 }
                    }
                }
            }
        });

        // === БУДУЄМО ГРАФІК 4: ЧАС НА ОСВОЄННЯ (КІЛЬЦЕВА ДІАГРАМА) ===
        const ctxLearning = document.getElementById('learningChart').getContext('2d');
        if (learningChart) learningChart.destroy();

        learningChart = new Chart(ctxLearning, {
            type: 'doughnut',
            data: {
                labels: [sw1.name, sw2.name],
                datasets: [
                    {
                        data: [learn1, learn2],
                        backgroundColor: [
                            'rgba(99, 102, 241, 0.85)',
                            'rgba(168, 85, 247, 0.85)'
                        ],
                        borderColor: [
                            'rgba(99, 102, 241, 1)',
                            'rgba(168, 85, 247, 1)'
                        ],
                        borderWidth: 2,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: window.innerWidth < 480 ? 10 : 12 }, padding: 15 }
                    },
                    title: {
                        display: true,
                        text: ' Час на освоєння (годин)',
                        font: { size: window.innerWidth < 480 ? 14 : 18, weight: '800' },
                        color: '#1e1b4b',
                        padding: { bottom: 15 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' год.';
                            }
                        }
                    }
                }
            }
        });
    }
});
