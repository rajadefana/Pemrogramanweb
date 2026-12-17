(function () {
    const menuButton = document.querySelector('.menu-toggle');
    if (menuButton) {
        menuButton.addEventListener('click', function () {
            document.body.classList.toggle('menu-open');
        });
    }

    const serviceSelect = document.getElementById('serviceSelect');
    const weightInput = document.getElementById('weightInput');
    const totalPreview = document.getElementById('totalPreview');

    function updateTotal() {
        if (!serviceSelect || !weightInput || !totalPreview) return;
        const option = serviceSelect.options[serviceSelect.selectedIndex];
        const price = Number(option ? option.dataset.price : 0);
        const weight = Number(weightInput.value || 0);
        totalPreview.value = 'Rp ' + Math.round(price * weight).toLocaleString('id-ID');
    }

    if (serviceSelect && weightInput) {
        serviceSelect.addEventListener('change', updateTotal);
        weightInput.addEventListener('input', updateTotal);
        updateTotal();
    }

    const chart = document.getElementById('incomeChart');
    if (chart) {
        const data = JSON.parse(chart.dataset.chart || '[]');
        const context = chart.getContext('2d');
        const width = chart.width;
        const height = chart.height;
        const padding = 32;
        const max = Math.max(1, ...data.map(function (item) { return Number(item.pendapatan); }));

        context.clearRect(0, 0, width, height);
        context.strokeStyle = '#2563eb';
        context.lineWidth = 3;
        context.beginPath();

        data.forEach(function (item, index) {
            const x = data.length === 1 ? width / 2 : padding + index * (width - padding * 2) / (data.length - 1);
            const y = height - padding - Number(item.pendapatan) / max * (height - padding * 2);
            if (index === 0) context.moveTo(x, y);
            else context.lineTo(x, y);
            context.fillStyle = '#2563eb';
            context.beginPath();
            context.arc(x, y, 4, 0, Math.PI * 2);
            context.fill();
        });
        context.stroke();

        context.fillStyle = '#64748b';
        context.font = '12px Arial';
        data.forEach(function (item, index) {
            const x = data.length === 1 ? width / 2 : padding + index * (width - padding * 2) / (data.length - 1);
            const label = item.tanggal ? item.tanggal.slice(8) : '';
            context.fillText(label, x - 7, height - 8);
        });
    }
})();

