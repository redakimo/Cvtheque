<footer class="bg-gray-900 text-gray-300 mt-20">
    <div class="max-w-7xl mx-auto px-4 py-12 grid grid-cols-1 md:grid-cols-4 gap-8">
        <div>
            <div class="flex items-center gap-2 mb-4">
                <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center">
                    <span class="text-white font-bold text-sm">CV</span>
                </div>
                <span class="text-white font-bold text-xl">CVthèque</span>
            </div>
            <p class="text-sm text-gray-400">La plateforme de mise en relation entre recruteurs et candidats au Maroc.</p>
        </div>

        <div>
            <h3 class="text-white font-semibold mb-4">Candidats</h3>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('jobs.index') }}" class="hover:text-white transition-colors">Offres d'emploi</a></li>
                <li><a href="{{ route('register') }}" class="hover:text-white transition-colors">Créer mon CV</a></li>
                <li><a href="{{ route('search') }}" class="hover:text-white transition-colors">Rechercher</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-white font-semibold mb-4">Recruteurs</h3>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('register') }}" class="hover:text-white transition-colors">Publier une offre</a></li>
                <li><a href="{{ route('search') }}" class="hover:text-white transition-colors">Rechercher des profils</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-white font-semibold mb-4">Légal</h3>
            <ul class="space-y-2 text-sm">
                <li><a href="#" class="hover:text-white transition-colors">Politique de confidentialité</a></li>
                <li><a href="#" class="hover:text-white transition-colors">Conditions d'utilisation</a></li>
                <li><a href="#" class="hover:text-white transition-colors">RGPD / Loi 09-08</a></li>
                <li><a href="#" class="hover:text-white transition-colors">Contact</a></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-gray-800 py-4">
        <div class="max-w-7xl mx-auto px-4 flex flex-col md:flex-row justify-between items-center gap-2 text-sm text-gray-500">
            <p>&copy; {{ date('Y') }} CVthèque. Tous droits réservés.</p>
            <p>Conforme <strong>RGPD</strong> & <strong>Loi 09-08 Maroc</strong></p>
        </div>
    </div>
</footer>
