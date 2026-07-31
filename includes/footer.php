        </main>
    </div>

    <script>
        // Cerrar modal al hacer clic fuera
        document.querySelectorAll('.modal-backdrop').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Función para abrir modal
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }

        // Función para cerrar modal
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        // Cerrar modal con Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-backdrop.active').forEach(m => m.classList.remove('active'));
            }
        });
    </script>
</body>
</html>
