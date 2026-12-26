<?php
/**
 * Grille tarifaire d'origine : tarifs de départ, en FCFA.
 *
 * Elle se modifie dans Nasir 360 > Tarifs. Ce fichier sert de point de départ et de secours.
 * Un prix à 0 s'affiche « Sur devis ». « services » relie une prestation aux cases du formulaire.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

return array(

	/* ---------- Forfaits mensuels ---------- */
	'forfaits'  => array(
		'court'      => 'Forfaits mensuels',
		'titre'      => "Forfaits\nmensuels",
		'note_titre' => 'Tarifs de départ',
		'note'       => 'Le devis précise les réseaux, le volume de contenus et les délais. Le budget de diffusion publicitaire se règle séparément auprès des plateformes.',
		'groupes'    => array(
			'reseaux' => array(
				'titre'    => 'Gestion des réseaux sociaux',
				'forme'    => 'formules',
				'unite'    => 'mois',
				'famille'  => 'Réseaux sociaux',
				'services' => 'reseaux-sociaux',
				'inclus'   => "La stratégie éditoriale\nLa création des contenus\nLa publication après validation\nLa modération des commentaires\nUn bilan mensuel",
				'plus'     => "Le suivi de votre fiche Google\nLe suivi des campagnes publicitaires\nLe suivi des demandes de rendez-vous",
				'lignes'   => array(
					'reseaux-essentiel'  => array( 'nom' => 'Essentiel', 'prix' => 100000, 'publications' => 4, 'reels' => 0, 'stories' => 4, 'seances' => 1 ),
					'reseaux-croissance' => array( 'nom' => 'Croissance', 'prix' => 175000, 'publications' => 8, 'reels' => 2, 'stories' => 10, 'seances' => 2, 'plus' => 1 ),
					'reseaux-premium'    => array( 'nom' => 'Premium', 'prix' => 250000, 'publications' => 12, 'reels' => 8, 'stories' => 18, 'seances' => 3, 'plus' => 1 ),
				),
			),
			'care'    => array(
				'titre'    => 'Nasir Business Care',
				'forme'    => 'niveaux',
				'unite'    => 'mois',
				'famille'  => 'Nasir Business Care',
				'a_part'   => 1, // Un abonnement complet : il n'est pas repris sur les pages de service.
				'services' => 'creation-sites-internet',
				'phrase'   => 'Votre site, vos boîtes mail et votre communication, suivis chaque mois. Chaque niveau comprend le précédent.',
				'lignes'   => array(
					'care-essential'    => array( 'nom' => 'Essential', 'prix' => 75000, 'texte' => "Maintenance d’un site\nSuivi du domaine\nSauvegardes\nGestion de 5 boîtes mail\nAssistance à distance" ),
					'care-professional' => array( 'nom' => 'Professional', 'prix' => 175000, 'texte' => "8 publications par mois sur 2 réseaux\nUn bilan des résultats", 'services' => 'creation-sites-internet,reseaux-sociaux' ),
					'care-premium'      => array( 'nom' => 'Premium', 'prix' => 300000, 'texte' => "Gestion d’une campagne publicitaire\nAutomatisation d’une tâche\nSuivi stratégique", 'services' => 'creation-sites-internet,reseaux-sociaux,web-marketing-seo' ),
				),
			),
		),
	),

	/* ---------- Sites web & interfaces ---------- */
	'sites-web' => array(
		'court'      => 'Sites web',
		'titre'      => "Sites web\n& interfaces",
		'note_titre' => 'Frais à prévoir séparément',
		'note'       => 'Le nom de domaine, l’hébergement, les licences et les frais des prestataires de paiement restent à votre charge. Nous chiffrons la rédaction et les prises de vue si vous ne fournissez pas les contenus.',
		'groupes'    => array(
			'creation' => array(
				'titre'    => 'Création et refonte de sites',
				'forme'    => 'liste',
				'unite'    => 'projet',
				'services' => 'creation-sites-internet',
				'phrase'   => 'Nos sites sont adaptés au mobile. Nous vous formons à leur gestion.',
				'lignes'   => array(
					'page-campagne'    => array( 'nom' => 'Page de campagne', 'prix' => 100000, 'texte' => 'Une page pour présenter une offre, avec formulaire ou bouton WhatsApp et suivi des clics.' ),
					'site-vitrine'     => array( 'nom' => 'Site vitrine', 'prix' => 400000, 'texte' => 'Jusqu’à 5 pages WordPress, formulaire de contact et réglages de base pour Google.' ),
					'site-reservation' => array( 'nom' => 'Site avec réservation', 'prix' => 350000, 'texte' => 'Présentation des services, choix d’un créneau et confirmation de la réservation par e-mail.' ),
					'boutique'         => array( 'nom' => 'Boutique en ligne', 'prix' => 750000, 'texte' => 'Intégration de 20 produits, panier, paramétrage des frais de livraison et d’un moyen de paiement.' ),
					'refonte'          => array( 'nom' => 'Refonte de site', 'prix' => 250000, 'texte' => 'Nouvelle présentation de 5 pages, reprise des contenus existants et redirections des anciennes adresses.' ),
					'plateforme'       => array( 'nom' => 'Plateforme sur mesure', 'prix' => 0, 'texte' => 'Espace client, formation en ligne ou application métier selon les fonctionnalités souhaitées.' ),
				),
			),
			'ux'       => array(
				'titre'    => 'Expérience utilisateur et design d’interface',
				'forme'    => 'liste',
				'unite'    => 'projet',
				'services' => 'ux-design',
				'lignes'   => array(
					'audit-parcours' => array( 'nom' => 'Audit du parcours client', 'prix' => 75000, 'texte' => 'Analyse d’un parcours sur mobile et ordinateur, avec recommandations classées par priorité.' ),
					'maquettes'      => array( 'nom' => 'Maquettes UX/UI', 'prix' => 150000, 'texte' => 'Conception de 3 écrans clés et d’un prototype cliquable avant développement.' ),
				),
			),
			'suivi'    => array(
				'titre'    => 'Suivi technique',
				'forme'    => 'liste',
				'unite'    => 'mois',
				'services' => 'creation-sites-internet',
				'lignes'   => array(
					'maintenance' => array( 'nom' => 'Maintenance WordPress', 'prix' => 35000, 'texte' => 'Mises à jour, sauvegardes et contrôle du bon fonctionnement d’un site.' ),
				),
			),
		),
	),

	/* ---------- Stratégie & visibilité ---------- */
	'strategie' => array(
		'court'      => 'Stratégie et visibilité',
		'titre'      => "Stratégie\n& visibilité",
		'note_titre' => 'Budget publicitaire',
		'note'       => 'Pour une campagne à la carte, comptez 75 000 FCFA de gestion. Si vous versez 50 000 FCFA à la plateforme pour la diffusion, le budget total atteint 125 000 FCFA par mois.',
		'groupes'    => array(
			'conseil'  => array(
				'titre'    => 'Stratégie, relations presse et formation',
				'forme'    => 'liste',
				'unite'    => 'prestation',
				'services' => 'strategie-conseil-communication',
				'lignes'   => array(
					'diagnostic' => array( 'nom' => 'Diagnostic digital', 'prix' => 75000, 'texte' => 'Analyse du site et de 2 réseaux sociaux, suivie d’un entretien sur les actions prioritaires.' ),
					'plan'       => array( 'nom' => 'Plan de communication', 'prix' => 500000, 'texte' => 'Définition des publics et des messages, choix des canaux, calendrier et budget sur 3 mois.' ),
					'presse'     => array( 'nom' => 'Relations presse', 'prix' => 300000, 'texte' => 'Rédaction d’un communiqué, sélection des médias, envoi et relance pour une annonce.' ),
					'formation'  => array( 'nom' => 'Formation en entreprise', 'prix' => 150000, 'texte' => 'Atelier de 3 heures pour 10 personnes maximum sur un thème au choix, avec exercices et support.' ),
				),
			),
			'mesure'   => array(
				'titre'    => 'Référencement et mesure des résultats',
				'forme'    => 'liste',
				'unite'    => 'projet',
				'services' => 'web-marketing-seo',
				'lignes'   => array(
					'fiche-google' => array( 'nom' => 'Fiche Google', 'prix' => 50000, 'texte' => 'Création ou optimisation d’une fiche pour un établissement, avec services, horaires et photos fournies.' ),
					'audit-seo'    => array( 'nom' => 'Audit SEO', 'prix' => 100000, 'texte' => 'Analyse technique et éditoriale de 10 pages, recherche de mots-clés et plan de correction.' ),
					'conversions'  => array( 'nom' => 'Suivi des conversions', 'prix' => 75000, 'texte' => 'Configuration de Google Analytics 4 et suivi de 3 actions, par exemple les demandes de devis.' ),
				),
			),
			'marketing' => array(
				'titre'    => 'Marketing digital à la carte',
				'forme'    => 'liste',
				'unite'    => 'mois',
				'services' => 'web-marketing-seo',
				'lignes'   => array(
					'seo-mensuel' => array( 'nom' => 'Référencement naturel', 'prix' => 150000, 'texte' => 'Optimisation de 4 pages, rédaction de 2 articles et suivi des recherches qui génèrent des visites.' ),
					'publicite'   => array( 'nom' => 'Meta Ads ou Google Ads', 'prix' => 75000, 'texte' => 'Gestion d’une campagne sur une plateforme, ciblage, ajustements et bilan.' ),
					'newsletter'  => array( 'nom' => 'Newsletter', 'prix' => 50000, 'texte' => 'Rédaction, mise en page et envoi d’une édition à votre liste de contacts, puis analyse des résultats.' ),
				),
			),
		),
	),

	/* ---------- Identité visuelle & contenus ---------- */
	'identite'  => array(
		'court'      => 'Identité et contenus',
		'titre'      => "Identité visuelle\n& contenus",
		'note_titre' => 'Préparer votre devis',
		'note'       => 'Les prix indiqués sont des tarifs de départ. Le devis confirme les quantités, les formats et les retouches incluses. L’impression, les achats d’espace et les déplacements hors de Dakar sont chiffrés séparément.',
		'groupes'    => array(
			'supports' => array(
				'titre'    => 'Identité visuelle et supports de communication',
				'forme'    => 'liste',
				'unite'    => 'projet',
				'services' => 'branding-identite-visuelle',
				'lignes'   => array(
					'logo'             => array( 'nom' => 'Création de logo', 'prix' => 75000, 'texte' => 'Deux pistes créatives et livraison du logo retenu en couleur et en monochrome, aux formats PNG et SVG.' ),
					'identite-visuelle' => array( 'nom' => 'Identité visuelle', 'prix' => 250000, 'texte' => 'Logo, palette de couleurs, typographies, règles d’utilisation et 3 modèles de publication.' ),
					'affiche'          => array( 'nom' => 'Affiche ou flyer', 'prix' => 25000, 'texte' => 'Création d’un visuel dans un format, livré en PDF pour impression et en image pour le web.' ),
					'plaquette'        => array( 'nom' => 'Plaquette commerciale', 'prix' => 100000, 'texte' => 'Mise en page de 4 pages à partir de vos textes et photos, avec livraison du PDF prêt à imprimer.' ),
				),
			),
			'contenus' => array(
				'titre'    => 'Rédaction, photographie et vidéo',
				'forme'    => 'liste',
				'unite'    => 'prestation',
				'services' => 'films-motion-design',
				'lignes'   => array(
					'article-seo'  => array( 'nom' => 'Article SEO', 'prix' => 35000, 'texte' => 'Recherche, rédaction et optimisation d’un article de 800 mots pour les moteurs de recherche.', 'services' => 'web-marketing-seo' ),
					'photo'        => array( 'nom' => 'Séance photo', 'prix' => 75000, 'texte' => 'Une heure de prises de vue à Dakar et livraison de 10 photos retouchées.' ),
					'reel'         => array( 'nom' => 'Montage d’un Reel', 'prix' => 35000, 'texte' => 'Montage vertical de 30 secondes à partir de vos vidéos, avec titrage et sous-titres.' ),
					'video'        => array( 'nom' => 'Vidéo promotionnelle', 'prix' => 250000, 'texte' => 'Scénario, tournage dans un seul lieu à Dakar et montage d’une vidéo de 30 à 45 secondes.' ),
					'motion'       => array( 'nom' => 'Motion design', 'prix' => 100000, 'texte' => 'Animation de votre logo, de vos textes et de vos visuels dans une vidéo de 30 secondes.' ),
				),
			),
		),
	),
);
