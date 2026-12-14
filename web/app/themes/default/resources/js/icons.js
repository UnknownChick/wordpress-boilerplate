import {
	ChartBar,
	ChevronDown,
	ChevronLeft,
	ChevronRight,
	CircleHelp,
	createIcons,
	Ellipsis,
	Folder,
	House,
	LogOut,
	Mail,
	MapPin,
	Menu,
	Phone,
	Search,
	Settings,
	Smile,
	Users,
	X,
} from 'lucide';

// My UI's bundled icons plus the site's contact icons. Add only what is used.
const icons = {
	ChartBar,
	ChevronDown,
	ChevronLeft,
	ChevronRight,
	CircleHelp,
	Ellipsis,
	Folder,
	House,
	LogOut,
	Mail,
	MapPin,
	Menu,
	Phone,
	Search,
	Settings,
	Smile,
	Users,
	X,
};

export function initIcons(root = document) {
	createIcons({ icons, root });
}
