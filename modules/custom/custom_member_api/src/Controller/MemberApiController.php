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
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Component\Utility\SafeMarkup;
use Drupal\Core\Render\Markup;



class MemberApiController extends ControllerBase
{
  public function memberByNid($id, Request $request)
  {

    // 🔹 CORS preflight
    if ($request->getMethod() === 'OPTIONS') {
      $response = new JsonResponse(null, 204);
      $response->headers->set('Access-Control-Allow-Origin', '*');
      $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
      $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
      return $response;
    }
    //change la requête avec le champs field_id_membre_wp, on recupere le onde pas l'id
    $query = \Drupal::entityQuery('node')
      ->accessCheck(TRUE)
      ->condition('type', 'member')
      ->condition('status', 1)
      ->condition('field_id_membre_wp', $id);
    $nids = $query->execute();
    $node = Node::load(reset($nids));
    //var_dump($node->get('field_teaser_media')->getValue()); exit;
    if (!$node || $node->bundle() !== 'member' || !$node->isPublished()) {
      return new JsonResponse(['error' => 'Membre introuvable'], 404);
    }

    $file_url_generator = \Drupal::service('file_url_generator');

    // 🔹 Helpers

    // Image unique via champ Média → Image
    $getImageUrl = function ($field) use ($node, $file_url_generator) {
      if (!$node->hasField($field) || $node->get($field)->isEmpty()) return null;
      $media = $node->get($field)->entity;
      if ($media && $media->hasField('field_image') && !$media->get('field_image')->isEmpty()) {
        $file = $media->get('field_image')->entity;
        return $file
          ? $file_url_generator->generateAbsoluteString($file->getFileUri())
          : null;
      }
      return null;
    };

    // Récupérer un lien simple (URL)
    $getLinkUrl = function ($field) use ($node) {
      if (!$node->hasField($field) || $node->get($field)->isEmpty()) return null;
      return $node->get($field)->first()->uri ?? null;
    };

    // Récupérer les valeurs multi-value simples
    $getMulti = function ($field) use ($node) {
      if (!$node->hasField($field) || $node->get($field)->isEmpty()) return [];
      return array_map(fn($i) => $i['value'], $node->get($field)->getValue());
    };

    // Récupérer les termes d'un champ de taxonomie
    $getTaxonomyTerms = function ($field) use ($node) {
      if (!$node->hasField($field) || $node->get($field)->isEmpty()) return [];
      $terms = [];
      foreach ($node->get($field) as $item) {
        $term = $item->entity;
        if ($term) {
          $terms[] = [
            'tid' => $term->id(),
            'name' => $term->getName(),
          ];
        }
      }
      return $terms;
    };

    // 🔹 Représentants
    $representants = [];
    if ($node->hasField('field_representant')) {
      foreach ($node->get('field_representant') as $item) {
        // Récupérer le paragraphe de type "representants" avec field_affiche = 1
        $ok = (int)$item->entity->get('field_affiche')->value;
        if (!$item->entity || $item->entity->get('field_affiche')->value != 1) {
          continue;
        }
        $paragraph = $item->entity;
        $user = $paragraph->get('field_utilisateur')->entity ?? null;
        if ($user) {
          $representants[] = [
            'uid' => $user->id(),
            'image_url' => $user->user_picture->entity ? $file_url_generator->generateAbsoluteString($user->user_picture->entity->getFileUri()) : null,
            'field_firstname' => $user->get('field_firstname')->value ?? '',
            'field_lastname' => $user->get('field_lastname')->value ?? '',
            'field_job' => $user->get('field_job')->value ?? '',
            'email' => $user->getEmail(),
            'telephone' => $user->get('field_phonenumber')->value ?? '',
          ];
        }
      }
    }

    // 🔹 Champ URL direct pour field_logo_wp
    $field_logo_wp = null;
    if ($node->hasField('field_logo_wp') && !$node->get('field_logo_wp')->isEmpty()) {
      $field_logo_wp = $node->get('field_logo_wp')->first()->target_id ?? null;
    }

    // 🔹 Résultat final
    $result = [
      'nid' => $node->id(),
      'id_membre_wp' => $node->get('field_id_membre_wp')->value ?? null,
      'title' => $node->getTitle(),
      'body' => !$node->get('body')->isEmpty() ? $node->get('body')->value : false,
      'field_adresse' => $node->get('field_adresse')->value ?? '',
      'field_email' => $node->get('field_email')->value ?? '',
      'field_site_web' => $getLinkUrl('field_site_web'),
      'field_facebook' => $getLinkUrl('field_facebook'),
      'field_instagram' => $getLinkUrl('field_instagram'),
      'field_linkedin' => $getLinkUrl('field_linkedin'),
      'field_logo_url' => $getImageUrl('field_logo'),
      'field_logo_wp' => $field_logo_wp,           // ✅ URL récupérée correctement
      'field_teaser_media' => $getImageUrl('field_teaser_media'),
      'field_telephone' => $getMulti('field_telephone'),
      'field_dirigeants' => $getMulti('field_dirigeants'),
      'field_categorie_membre' => $getTaxonomyTerms('field_categorie_membre'),
      'field_representants' => $representants,
    ];

    $response = new JsonResponse($result);
    $response->headers->set('Access-Control-Allow-Origin', '*');

    return $response;
  }



  /**
   * Liste tous les membres publiés.
   */

  public function list(Request $request)
  {

    // 🔹 Gérer la requête preflight OPTIONS
    if ($request->getMethod() === 'OPTIONS') {
      $response = new JsonResponse(null);
      $response->headers->set('Access-Control-Allow-Origin', '*');
      $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
      $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
      return $response;
    }

    // 🔹 Récupération des nodes de type 'member' actifs
    $query = \Drupal::entityQuery('node')
      ->accessCheck(TRUE)
      ->condition('type', 'member')
      ->condition('status', 1)
      ->sort('created', 'DESC');
    $nids = $query->execute();

    $nodes = Node::loadMultiple($nids);
    $result = [];
    $file_url_generator = \Drupal::service('file_url_generator');

    // 🔹 Helpers
    $getImageUrl = function ($field_name) use ($file_url_generator) {
      return function ($node) use ($field_name, $file_url_generator) {
        if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
          return null;
        }
        $media = $node->get($field_name)->entity;
        if ($media && $media->hasField('field_image') && !$media->get('field_image')->isEmpty()) {
          $file = $media->get('field_image')->entity;
          if ($file) {
            return $file_url_generator->generateAbsoluteString($file->getFileUri());
          }
        }
        return null;
      };
    };

    $getLinkUrl = function ($field_name) {
      return function ($node) use ($field_name) {
        if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
          return null;
        }
        $link = $node->get($field_name)->first();
        return $link ? $link->uri : null;
      };
    };

    $getMultiValues = function ($field_name) {
      return function ($node) use ($field_name) {
        if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
          return [];
        }
        $values = [];
        foreach ($node->get($field_name) as $item) {
          $values[] = $item->value;
        }
        return $values;
      };
    };

    // 🔹 Parcours des nodes
    foreach ($nodes as $node) {

      // Représentants
      $representants = [];
      if ($node->hasField('field_representant')) {
        foreach ($node->get('field_representant') as $item) {
          // Récupérer le paragraphe de type "representants" avec field_affiche = 1
          $ok = (int)$item->entity->get('field_affiche')->value;
          if (!$item->entity || $item->entity->get('field_affiche')->value != 1) {
            continue;
          }
          $paragraph = $item->entity;
          $user = $paragraph->get('field_utilisateur')->entity ?? null;
          if ($user) {
            $representants[] = [
              'uid' => $user->id(),
              'image_url' => $user->user_picture->entity ? $file_url_generator->generateAbsoluteString($user->user_picture->entity->getFileUri()) : null,
              'field_firstname' => $user->get('field_firstname')->value ?? '',
              'field_lastname' => $user->get('field_lastname')->value ?? '',
              'field_job' => $user->get('field_job')->value ?? '',
              'email' => $user->getEmail(),
              'telephone' => $user->get('field_phonenumber')->value ?? '',
            ];
          }
        }
      }

      // 🔹 Champ URL direct pour field_logo_wp
      $field_logo_wp = null;
      if ($node->hasField('field_logo_wp') && !$node->get('field_logo_wp')->isEmpty()) {
        $field_logo_wp = $node->get('field_logo_wp')->first()->target_id ?? null;
      }

      // 🔹 Champs taxonomie pour field_categorie_membre
      $categories = [];
      if ($node->hasField('field_categorie_membre') && !$node->get('field_categorie_membre')->isEmpty()) {
        foreach ($node->get('field_categorie_membre') as $item) {
          $term = $item->entity;
          if ($term) {
            $categories[] = [
              'tid' => $term->id(),
              'name' => $term->getName(),
            ];
          }
        }
      }

      $result[] = [
        'nid' => $node->id(),
        'id_membre_wp' => $node->get('field_id_membre_wp')->value ?? null,
        'title' => $node->getTitle(),
        'body' => $node->hasField('body') && !$node->get('body')->isEmpty() ? $node->get('body')->value : false,
        'field_adresse' => $node->get('field_adresse')->value ?? '',
        'field_channel' => $node->get('field_channel')->value ?? '',
        'field_email' => $node->get('field_email')->value ?? '',
        'field_facebook' => $getLinkUrl('field_facebook')($node),
        'field_instagram' => $getLinkUrl('field_instagram')($node),
        'field_linkedin' => $getLinkUrl('field_linkedin')($node),
        'field_logo_url' => $getImageUrl('field_logo')($node),
        'field_logo_wp' => $field_logo_wp, // ✅ URL correcte
        'field_teaser_media_url' => $getImageUrl('field_teaser_media')($node),
        'field_site_web' => $getLinkUrl('field_site_web')($node),
        'field_telephone' => $getMultiValues('field_telephone')($node),
        'field_contributions' => $getMultiValues('field_contributions')($node),
        'field_dirigeants' => $getMultiValues('field_dirigeants')($node),
        'field_galerie' => $getMultiValues('field_galerie')($node),
        'field_id_membre_wp' => $node->get('field_id_membre_wp')->value ?? null,
        'field_references_notables' => $getMultiValues('field_references_notables')($node),
        'field_categorie_membre' => $categories, // ✅ tableau {tid, name}
        'field_representants' => $representants,
      ];
    }

    // 🔹 Création de la réponse JSON avec CORS
    $response = new JsonResponse($result);
    $response->headers->set('Access-Control-Allow-Origin', '*');
    $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');

    return $response;
  }

  public function accept($node)
  {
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
          'field_jobt' => $node->get('field_fonction_du_demandeur'),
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
      } else {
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
  public function refuse($node)
  {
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
