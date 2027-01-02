
document.getElementById('export-report').addEventListener('click', () => {
  const text = id => document.getElementById(id).textContent.trim();
  const rows = [
    ['Item', 'Total'],
    ['Parcel Count', text('count-total')],
    ['Today', text('count-today')],
    ['This Week', text('count-week')],
    ['This Month', text('count-month')],
    ['Collected Today', text('collected-today')],
    ['Collected Yesterday', text('collected-yesterday')]
  ];
  const link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([rows.map(r => r.join(',')).join('\n')], { type: 'text/csv' }));
  link.download = 'parcelgo-report-' + new Date().toLocaleDateString('en-CA') + '.csv';
  link.click();
});