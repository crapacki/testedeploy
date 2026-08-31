(function () {
  const board = document.getElementById('kanban-board');
  if (!board) {
    return;
  }

  let draggedCard = null;

  board.addEventListener('dragstart', (event) => {
    const card = event.target.closest('.kanban-card');
    if (!card) {
      return;
    }
    draggedCard = card;
    card.classList.add('dragging');
    event.dataTransfer.effectAllowed = 'move';
  });

  board.addEventListener('dragend', () => {
    if (draggedCard) {
      draggedCard.classList.remove('dragging');
    }
    draggedCard = null;
    board.querySelectorAll('.kanban-column').forEach((col) => col.classList.remove('drag-over'));
  });

  board.querySelectorAll('.kanban-column').forEach((column) => {
    column.addEventListener('dragover', (event) => {
      event.preventDefault();
      event.dataTransfer.dropEffect = 'move';
      column.classList.add('drag-over');
    });

    column.addEventListener('dragleave', () => {
      column.classList.remove('drag-over');
    });

    column.addEventListener('drop', async (event) => {
      event.preventDefault();
      column.classList.remove('drag-over');

      if (!draggedCard) {
        return;
      }

      const previousColumn = draggedCard.closest('.kanban-column');
      const newStage = column.dataset.stage;
      const phone = draggedCard.dataset.phone;

      if (previousColumn === column) {
        return;
      }

      const dropzone = column.querySelector('[data-dropzone]');
      dropzone.appendChild(draggedCard);
      updateColumnCounts();

      try {
        const response = await fetch('api/update_stage.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
          body: JSON.stringify({ phone_number: phone, stage: newStage }),
        });

        if (!response.ok) {
          throw new Error('Falha ao atualizar estagio');
        }
      } catch (error) {
        // Reverte em caso de erro
        const previousDropzone = previousColumn.querySelector('[data-dropzone]');
        previousDropzone.appendChild(draggedCard);
        updateColumnCounts();
        alert('Nao foi possivel mover o cliente. Tente novamente.');
      }
    });
  });

  function updateColumnCounts() {
    board.querySelectorAll('.kanban-column').forEach((column) => {
      const count = column.querySelectorAll('.kanban-card').length;
      const badge = column.querySelector('span.text-xs.font-medium.text-slate-400');
      if (badge) {
        badge.textContent = String(count);
      }
    });
  }
})();
