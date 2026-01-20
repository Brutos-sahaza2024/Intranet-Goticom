const modal = document.getElementById('myModal');
    const closeModalBtn = document.getElementById('closeModalBtn');
    // Récupérer les éléments
   // Fonction pour afficher le modal avec les valeurs dynamiques
   //email, lastname, firstname, society, telephone, documents, description, commentaire__value
   function openModal(title, societe, firstname, lastname,email, telephone, commentaire, documents ) {
    // Mettre à jour le contenu du modal
    document.getElementById('modal-title').textContent = title;
    document.getElementById('modal-societe').textContent = societe;
    document.getElementById('modal-firstname').textContent = firstname;
    document.getElementById('modal-lastname').textContent = lastname;
    document.getElementById('modal-email').textContent = email;
    document.getElementById('modal-telephone').textContent = telephone;    
    document.getElementById('modal-commentaire').textContent = commentaire;    
    //document.getElementById('modal-document').innerHTML ='<embed src="/intranet/modules/custom/submission/src/Form/images/' + documents + '" type="application/pdf" width="400" height="254" /> '; 

    var fileExtension = documents.split('.').pop().toLowerCase();

 if (fileExtension === "pdf") {
      document.getElementById('modal-document').innerHTML = '<embed src="/intranet/modules/custom/submission/src/Form/images/' + documents + '" type="application/pdf" width="400" height="254" />';
  } else if (fileExtension === "docx") {
      var fileUrl = '/intranet/modules/custom/submission/src/Form/images/'+documents;
      document.getElementById('modal-document').innerHTML = '<a class="encre_document" href="'+ fileUrl +'" target="_blank"> Cliquez ici pour télécharger le fichier </a>';
  } else if (fileExtension === "jpg" || fileExtension === "jpeg" || fileExtension === "png") {
      document.getElementById('modal-document').innerHTML = '<img src="/intranet/modules/custom/submission/src/Form/images/' + documents + '" width="400" height="254" />';
  } else {
      document.getElementById('modal-document').innerHTML = "Format de fichier non pris en charge.";
  }
  


    
    // Afficher le modal
    modal.style.display = 'block';
  }

  
  // Fermer le modal
  closeModalBtn.onclick = function() {
    modal.style.display = 'none';
  };

  // Fermer le modal si on clique en dehors de la fenêtre
  window.onclick = function(event) {
    if (event.target === modal) {
      modal.style.display = 'none';
    }
  };

  // Boucle sur les éléments de la liste et ajouter l'événement
  const items = document.querySelectorAll('.item');
  items.forEach(item => {
    item.addEventListener('click', function() {
      const title = item.getAttribute('data-title');      
      const societe = item.getAttribute('data-society');      
      const firstname = item.getAttribute('data-firstname');      
      const lastname = item.getAttribute('data-lastname');      
      const email = item.getAttribute('data-email');      
      const telephone = item.getAttribute('data-telephone');      
      const commentaire = item.getAttribute('data-commentaire');      
      const documents = item.getAttribute('data-document');           

      
      
      // Ouvrir le modal avec les valeurs de l'élément cliqué
      openModal(title, societe, firstname, lastname, email,telephone,commentaire,documents);
    });
  });

const span = document.getElementById("appel_d_offre");
const valeur = span.getAttribute("data-echanges");
if(valeur > 0) {
  let title = "Historique d'Appel d'Offre";
  const titre = document.querySelector(".appel_d_offre_titre");
  titre.textContent = title;

  console.log(titre.textContent);
}