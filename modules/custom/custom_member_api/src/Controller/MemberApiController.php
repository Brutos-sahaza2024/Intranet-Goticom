<?php

namespace Drupal\custom_member_api\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Drupal\Core\Url;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\file\Entity\File;
use Drupal\Core\Link;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Access\AccessDeniedHttpException;
use Drupal\user\Entity\User;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Component\Utility\SafeMarkup;
use Drupal\Core\Render\Markup;


class MemberApiController extends ControllerBase {

  /**
   * Liste tous les membres publiés.
   */

public function list() {
  $query = \Drupal::entityQuery('node')
    ->accessCheck(TRUE)
    ->condition('type', 'member')
    ->condition('status', 1)
    ->sort('created', 'DESC');
  $nids = $query->execute();

  $nodes = Node::loadMultiple($nids);
  $result = [];

  $file_url_generator = \Drupal::service('file_url_generator');

  foreach ($nodes as $node) {

    // Helper pour récupérer l'URL d'une image via un champ Media.
    $getImageUrl = function($field_name) use ($node, $file_url_generator) {
      if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
        return null;
      }

      $media = $node->get($field_name)->entity;
      if ($media) {
        // Adapter selon le nom du champ de fichier dans le media (ex : field_image).
        if ($media->hasField('field_image') && !$media->get('field_image')->isEmpty()) {
          $file = $media->get('field_image')->entity;
          if ($file) {
            return $file_url_generator->generateAbsoluteString($file->getFileUri());
          }
        }
      }

      return null;
    };

    // Helper pour récupérer l'URI d'un champ lien.
    $getLinkUrl = function($field_name) use ($node) {
      if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
        return null;
      }
      $link = $node->get($field_name)->first();
      return $link ? $link->uri : null;
    };

    // Traitement des représentants (users référencés).
    $representants = [];
    if ($node->hasField('field_representants') && !$node->get('field_representants')->isEmpty()) {
      foreach ($node->get('field_representants') as $item) {
        $user = $item->entity;
        if ($user) {
          $representants[] = [
            'uid' => $user->id(),
            'field_firstname' => $user->get('field_firstname')->value ?? '',
            'field_lastname' => $user->get('field_lastname')->value ?? '',
            'field_jobtitle' => $user->get('field_jobtitle')->value ?? '',
          ];
        }
      }
    }

    $result[] = [
      'nid' => $node->id(),
      'title' => $node->getTitle(),
      'field_activites' => $node->get('field_activites')->value ?? '',
      'field_adresse' => $node->get('field_adresse')->value ?? '',
      'field_channel' => $node->get('field_channel')->value ?? '',
      'field_email' => $node->get('field_email')->value ?? '',
      'field_facebook' => $getLinkUrl('field_facebook'),
      'field_instagram' => $getLinkUrl('field_instagram'),
      'field_linkedin' => $getLinkUrl('field_linkedin'),
      'field_logo_url' => $getImageUrl('field_logo'),
      'field_representants' => $representants,
      'field_site_web' => $getLinkUrl('field_site_web'),
      'field_teaser_media_url' => $getImageUrl('field_teaser_media'),
      'field_teaser_text' => $node->get('field_teaser_text')->value ?? '',
      'field_telephone' => $node->get('field_telephone')->value ?? '',
    ];
  }

  return new JsonResponse($result);
}
public function accept($node) {
    $node = Node::load($node);

    if (!$node || $node->bundle() !== 'member') {
      throw new AccessDeniedHttpException('Contenu non valide.');
    }

    $node->set('status', 1);
    $email = $node->get('field_email_du_demandeur')->value ?? NULL;
    $username = $node->get('field_nom_du_demandeur')->value;
    $user = NULL;
    $user_was_linked = false;

  if ($email && $username) {
      // Vérifier si l'utilisateur n'existe pas déjà
      $existing_users = \Drupal::entityTypeManager()
        ->getStorage('user')
        ->loadByProperties(['mail' => $email]);

      if (empty($existing_users)) {
        $user = User::create([
          'name' => $username,
          'mail' => $email,
          'status' => 1,
          'pass' => 'Manao@hoana2025',
          'roles' => ['manager'],
          'field_lastname' => $node->get('field_nom_du_demandeur'),
          'field_firstname' => $node->get('field_prenom_du_demandeur'),
          'field_jobtitle' => $node->get('field_fonction_du_demandeur'),
        ]);
        $user->enforceIsNew();
        $user->save();
        $node->set('field_representants', ['target_id' => $user->id()]);
        $user_was_linked = true;
        // Envoyer l'email
        $mailManager = \Drupal::service('plugin.manager.mail');
        $module = 'custom_member_api';
        $key = 'new_account_created';
        $to = $email;
        $params['subject'] = 'Vos accès au portail GOTICOM';
        $params['message'] = "
                            <html>
                            <body>
                              Bonjour $username,<br><br>
                              Votre compte utilisateur a été créé sur le portail GOTICOM.<br><br>
                              <strong>Identifiant : </strong>$username<br>
                              <strong>Mot de passe : </strong>Manao@hoana2025<br><br>
                              Vous pouvez vous connecter ici : <a href='https://goticom.marketica-madagascar.com/intranet'>Connexion</a><br><br>
                              Nous vous prions de mettre à jour vos informations personelles et pour votre entreprise.
                              Merci.
                            </body>
                            </html>
                          ";

        $langcode = \Drupal::currentUser()->getPreferredLangcode();
        $send = true;

        $mailManager->mail($module, $key, $to, $langcode, $params, NULL, $send);
        $this->messenger()->addStatus("Un compte utilisateur a été créé pour $username.");
      }
      else {
        $this->messenger()->addWarning("Un utilisateur avec l'email $email existe déjà.");
      }
    } else {
      $this->messenger()->addError("Impossible de créer un utilisateur : email ou nom manquant.");
    }
    if ($user_was_linked) {
      $node->save();
      $this->messenger()->addStatus('Le membre a été accepté.');
    }
    
    return new RedirectResponse('/intranet/node/' . $node->id());
  }
public function refuse($node) {
    $node = Node::load($node);

    if (!$node || $node->bundle() !== 'member') {
      throw new AccessDeniedHttpException('Contenu non valide.');
    }

    $node->set('status', 0); // Statut = brouillon
    $node->save();

    $this->messenger()->addWarning('Le membre a été refusé.');
    return new RedirectResponse('/intranet/node/' . $node->id());
  }
  
}
