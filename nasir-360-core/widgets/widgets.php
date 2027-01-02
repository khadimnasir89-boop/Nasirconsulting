<?php
/**
 * Les widgets Elementor : un par section.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Widget_Hero extends N360_Widget {
	public function section() {
		return 'hero';
	}
}

final class N360_Widget_Entete extends N360_Widget {
	public function section() {
		return 'entete';
	}
}

final class N360_Widget_Enseigne extends N360_Widget {
	public function section() {
		return 'enseigne';
	}
}

final class N360_Widget_Logos extends N360_Widget {
	public function section() {
		return 'logos';
	}
}

final class N360_Widget_Tour extends N360_Widget {
	public function section() {
		return 'tour';
	}
}

final class N360_Widget_Solution extends N360_Widget {
	public function section() {
		return 'solution';
	}
}

final class N360_Widget_Projets extends N360_Widget {
	public function section() {
		return 'projets';
	}
}

final class N360_Widget_Films extends N360_Widget {
	public function section() {
		return 'films';
	}
}

final class N360_Widget_Methode extends N360_Widget {
	public function section() {
		return 'methode';
	}
}

final class N360_Widget_Valeurs extends N360_Widget {
	public function section() {
		return 'valeurs';
	}
}

final class N360_Widget_Temoignages extends N360_Widget {
	public function section() {
		return 'temoignages';
	}
}

final class N360_Widget_Equipe extends N360_Widget {
	public function section() {
		return 'equipe';
	}
}

final class N360_Widget_Journal extends N360_Widget {
	public function section() {
		return 'journal';
	}
}

final class N360_Widget_Appel extends N360_Widget {
	public function section() {
		return 'appel';
	}
}

final class N360_Widget_Contact extends N360_Widget {
	public function section() {
		return 'contact';
	}
}

final class N360_Widget_Prestations extends N360_Widget {
	public function section() {
		return 'prestations';
	}
}

final class N360_Widget_Voisins extends N360_Widget {
	public function section() {
		return 'voisins';
	}
}

final class N360_Widget_Ecrans extends N360_Widget {
	public function section() {
		return 'ecrans';
	}
}

final class N360_Widget_Comptoir extends N360_Widget {
	public function section() {
		return 'comptoir';
	}
}

final class N360_Widget_Faq extends N360_Widget {
	public function section() {
		return 'faq';
	}
}

final class N360_Widget_Qr extends N360_Widget {
	public function section() {
		return 'qr';
	}
}

final class N360_Widget_Duo_Solutions extends N360_Widget {
	public function section() {
		return 'duo-solutions';
	}
}

final class N360_Widget_Chiffres extends N360_Widget {
	public function section() {
		return 'chiffres';
	}
}

final class N360_Widget_Missions extends N360_Widget {
	public function section() {
		return 'missions';
	}
}

final class N360_Widget_Tarifs_Tete extends N360_Widget {
	public function section() {
		return 'tarifs-tete';
	}
}

final class N360_Widget_Tarifs extends N360_Widget {
	public function section() {
		return 'tarifs';
	}
}

/**
 * Classes à déclarer auprès d'Elementor.
 *
 * @return string[]
 */
function n360_classes_widgets() {
	return array(
		'N360_Widget_Hero',
		'N360_Widget_Entete',
		'N360_Widget_Enseigne',
		'N360_Widget_Logos',
		'N360_Widget_Tour',
		'N360_Widget_Solution',
		'N360_Widget_Duo_Solutions',
		'N360_Widget_Chiffres',
		'N360_Widget_Missions',
		'N360_Widget_Projets',
		'N360_Widget_Films',
		'N360_Widget_Methode',
		'N360_Widget_Valeurs',
		'N360_Widget_Temoignages',
		'N360_Widget_Equipe',
		'N360_Widget_Journal',
		'N360_Widget_Appel',
		'N360_Widget_Contact',
		'N360_Widget_Prestations',
		'N360_Widget_Voisins',
		'N360_Widget_Ecrans',
		'N360_Widget_Comptoir',
		'N360_Widget_Tarifs_Tete',
		'N360_Widget_Tarifs',
		'N360_Widget_Faq',
		'N360_Widget_Qr',
	);
}
