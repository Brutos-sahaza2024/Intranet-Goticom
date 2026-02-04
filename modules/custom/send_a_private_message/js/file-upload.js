(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.fileUploadIcon = {
    attach: function (context, settings) {
      
      // === FONCTION COMMUNE POUR FILE ET IMAGE ===
      function setupUploadIcon(wrapper, iconClass, iconHtml) {
        const fileInput = wrapper.querySelector('input[type="file"]');
        const uploadButton = wrapper.querySelector('.upload-button');
        const mainContainer = wrapper.querySelector('.form-managed-file__main');
        
        if (!fileInput || !mainContainer) return;

        // Vérifier si l'icône existe déjà
        if (mainContainer.querySelector('.' + iconClass)) return;

        // Créer l'icône
        const iconTrigger = document.createElement('div');
        iconTrigger.className = iconClass;
        iconTrigger.innerHTML = iconHtml;
        iconTrigger.setAttribute('title', 'Joindre un fichier');
        
        // Insérer l'icône avant l'input
        mainContainer.insertBefore(iconTrigger, fileInput);

        // Masquer tous les éléments sauf l'icône
        const formItem = wrapper.closest('.form-item');
        if (formItem) {
          const label = formItem.querySelector('.form-item__label');
          if (label) label.style.display = 'none';
          
          const description = formItem.querySelector('.form-item__description');
          if (description) description.style.display = 'none';
        }

        // Masquer le summary et nettoyer le details
        const fieldWrapper = wrapper.closest('[id*="edit-field"]');
        if (fieldWrapper) {
          const summary = fieldWrapper.querySelector('.claro-details__summary');
          if (summary) summary.style.display = 'none';
          
          const details = fieldWrapper.querySelector('details');
          if (details) {
            details.style.border = 'none';
            details.style.padding = '0';
            details.style.margin = '0';
            details.style.background = 'transparent';
            details.style.boxShadow = 'none';
          }
          
          const detailsWrapper = fieldWrapper.querySelector('.claro-details__wrapper');
          if (detailsWrapper) {
            detailsWrapper.style.padding = '0';
            detailsWrapper.style.margin = '0';
          }
        }

        // Gérer le clic sur l'icône
        iconTrigger.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          fileInput.click();
        });

        // Gérer la sélection de fichier
        fileInput.addEventListener('change', function () {
          if (this.files && this.files[0]) {
            const fileName = this.files[0].name;
            
            wrapper.classList.add('has-file');
            iconTrigger.innerHTML = '<i class="bi bi-check-circle-fill"></i>';
            iconTrigger.classList.add('uploading');
            iconTrigger.setAttribute('title', fileName);
            
            if (uploadButton) {
              uploadButton.click();
            }
          }
        });

        // Réinitialiser après upload
        if (uploadButton) {
          uploadButton.addEventListener('click', function() {
            setTimeout(function() {
              iconTrigger.classList.remove('uploading');
            }, 1000);
          });
        }
      }

      // === TRAITER LE CHAMP FILE ===
      once('file-upload-icon', '.field--name-field-file .form-managed-file', context).forEach(function (wrapper) {
        setupUploadIcon(
          wrapper, 
          'custom-file-icon-trigger', 
          '<i class="bi bi-file-earmark-arrow-up"></i>'
        );
      });

      // === TRAITER LE CHAMP IMAGE ===
      once('image-upload-icon', '.field--name-field-image .image-widget', context).forEach(function (wrapper) {
        setupUploadIcon(
          wrapper, 
          'custom-image-icon-trigger', 
          '<i class="bi bi-image"></i>'
        );
      });
    }
  };
})(Drupal, once);