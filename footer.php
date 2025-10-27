</div>
            </div>
        </main>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 no-print">
        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center">
                <div class="text-sm text-gray-500">
                    © <?php echo date('Y'); ?> Rezervasyon Sistemi. Tüm hakları saklıdır.
                    <span class="mx-1">•</span>
                    <a href="https://furkanyildirim.com" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800">Furkan YILDIRIM</a>
                </div>
                <div class="flex items-center space-x-4 text-sm text-gray-500">
                    <span>
                        <i class="fas fa-clock mr-1"></i>
                        Son güncelleme: <?php echo date('d.m.Y H:i'); ?>
                    </span>
                    <?php if (isLoggedIn()): ?>
                        <span>
                            <i class="fas fa-user mr-1"></i>
                            <?php echo escape($_SESSION['user_name']); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </footer>

    <!-- Loading Overlay -->
    <div id="loading-overlay" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
            <p class="mt-4 text-gray-700">Yükleniyor...</p>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirm-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm mx-4">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-400 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-lg font-medium text-gray-900" id="confirm-title">Emin misiniz?</h3>
                </div>
            </div>
            <div class="text-sm text-gray-500 mb-6" id="confirm-message">
                Bu işlemi gerçekleştirmek istediğinizden emin misiniz?
            </div>
            <div class="flex justify-end space-x-3">
                <button onclick="closeConfirmModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 transition">
                    İptal
                </button>
                <button id="confirm-button" class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 transition">
                    Onayla
                </button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="success-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm mx-4">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-lg font-medium text-gray-900">Başarılı!</h3>
                </div>
            </div>
            <div class="text-sm text-gray-500 mb-6" id="success-message">
                İşlem başarıyla tamamlandı.
            </div>
            <div class="flex justify-end">
                <button onclick="closeSuccessModal()" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 transition">
                    Tamam
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Loading functions
        function showLoading() {
            document.getElementById('loading-overlay').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loading-overlay').style.display = 'none';
        }

        // Confirmation modal
        function showConfirmModal(title, message, onConfirm) {
            document.getElementById('confirm-title').textContent = title;
            document.getElementById('confirm-message').textContent = message;
            document.getElementById('confirm-modal').style.display = 'flex';
            
            document.getElementById('confirm-button').onclick = function() {
                onConfirm();
                closeConfirmModal();
            };
        }

        function closeConfirmModal() {
            document.getElementById('confirm-modal').style.display = 'none';
        }

        // Success modal
        function showSuccessModal(message) {
            document.getElementById('success-message').textContent = message;
            document.getElementById('success-modal').style.display = 'flex';
        }

        function closeSuccessModal() {
            document.getElementById('success-modal').style.display = 'none';
        }

        // Auto-close success modal after 3 seconds
        function showSuccessModalAuto(message) {
            showSuccessModal(message);
            setTimeout(closeSuccessModal, 3000);
        }

        // AJAX helper
        function ajaxRequest(url, method, data, onSuccess, onError) {
            showLoading();
            
            const xhr = new XMLHttpRequest();
            xhr.open(method, url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                onSuccess(response);
                            } else {
                                onError(response.message || 'Bir hata oluştu.');
                            }
                        } catch (e) {
                            onError('Sunucu yanıtı işlenemedi.');
                        }
                    } else {
                        onError('Sunucu hatası: ' + xhr.status);
                    }
                }
            };
            
            xhr.send(data);
        }

        // Form validation
        function validateForm(formId) {
            const form = document.getElementById(formId);
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            
            for (let input of inputs) {
                if (!input.value.trim()) {
                    input.focus();
                    showNotification('Lütfen tüm zorunlu alanları doldurun.', 'error');
                    return false;
                }
            }
            
            return true;
        }

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 max-w-sm slide-in`;
            
            const bgColor = type === 'success' ? 'bg-green-50 border-green-200 text-green-800' :
                           type === 'error' ? 'bg-red-50 border-red-200 text-red-800' :
                           'bg-blue-50 border-blue-200 text-blue-800';
            
            const icon = type === 'success' ? 'fa-check-circle' :
                        type === 'error' ? 'fa-exclamation-circle' :
                        'fa-info-circle';
            
            notification.innerHTML = `
                <div class="rounded-lg shadow-lg p-4 ${bgColor}">
                    <div class="flex items-center">
                        <i class="fas ${icon} mr-3 text-lg"></i>
                        <div class="flex-1">
                            <p class="text-sm font-medium">${message}</p>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-3 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        // Date formatting
        function formatDate(dateString, format = 'dd.mm.yyyy HH:MM') {
            const date = new Date(dateString);
            
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            
            return format
                .replace('dd', day)
                .replace('mm', month)
                .replace('yyyy', year)
                .replace('HH', hours)
                .replace('MM', minutes);
        }

        // Print function
        function printPage() {
            window.print();
        }

        // Export to CSV
        function exportToCSV(data, filename) {
            const csv = convertToCSV(data);
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            
            if (link.download !== undefined) {
                const url = URL.createObjectURL(blob);
                link.setAttribute('href', url);
                link.setAttribute('download', filename);
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        }

        function convertToCSV(data) {
            if (!data || data.length === 0) return '';
            
            const headers = Object.keys(data[0]);
            const csvHeaders = headers.join(',');
            
            const csvRows = data.map(row => {
                return headers.map(header => {
                    const value = row[header] || '';
                    return `"${String(value).replace(/"/g, '""')}"`;
                }).join(',');
            });
            
            return [csvHeaders, ...csvRows].join('\n');
        }

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            // Add tooltip functionality
            const tooltipElements = document.querySelectorAll('[data-tooltip]');
            
            tooltipElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'absolute z-50 px-2 py-1 text-xs text-white bg-gray-800 rounded shadow-lg';
                    tooltip.textContent = this.getAttribute('data-tooltip');
                    tooltip.style.top = (this.offsetTop - 30) + 'px';
                    tooltip.style.left = this.offsetLeft + 'px';
                    tooltip.id = 'tooltip';
                    document.body.appendChild(tooltip);
                });
                
                element.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+P for print
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                printPage();
            }
            
            // Escape to close modals
            if (e.key === 'Escape') {
                closeConfirmModal();
                closeSuccessModal();
                document.getElementById('loading-overlay').style.display = 'none';
            }
        });
    </script>
</body>
</html>

<?php
// Output buffering'i sonlandır
if (ob_get_level()) {
    ob_end_flush();
}
?>
