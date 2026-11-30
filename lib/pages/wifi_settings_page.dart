import 'package:flutter/material.dart';

import '../controllers/wifi_session_controller.dart';
import '../data/wifi_router.dart';
import '../widgets/status_banner.dart';
import '../widgets/wifi_band_card.dart';
import 'technician_page.dart';

class WifiSettingsPage extends StatelessWidget {
  const WifiSettingsPage({super.key, required this.controller});

  final WifiSessionController controller;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: controller,
      builder: (context, _) {
        final settings = controller.settingsByBand;
        return Scaffold(
          appBar: AppBar(
            title: const Text('Your Wi-Fi'),
            actions: [
              IconButton(
                tooltip: 'For your internet technician',
                icon: const Icon(Icons.settings_outlined),
                onPressed: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => TechnicianPage(controller: controller),
                  ),
                ),
              ),
            ],
          ),
          body: SafeArea(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(
                  'Change your Wi-Fi name or password without opening the '
                  'router settings.',
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 8),
                const Row(
                  children: [
                    Icon(Icons.info_outline, size: 18),
                    SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Make sure this phone is connected to your home Wi-Fi.',
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                StatusBanner(
                  kind: controller.bannerKind,
                  message: controller.bannerMessage,
                  onRetry: controller.retryConnection,
                ),
                const SizedBox(height: 8),
                WifiBandCard(
                  title: 'Main Wi-Fi (2.4 GHz)',
                  subtitle: 'Best for longer distances',
                  band: WifiBand.ghz24,
                  settings: settings[WifiBand.ghz24],
                  busy: controller.busy || controller.initializing,
                  onSave: (band, name, password) =>
                      controller.saveBand(band, name: name, password: password),
                ),
                WifiBandCard(
                  title: 'Fast Wi-Fi (5 GHz)',
                  subtitle: 'Best for speed nearby',
                  band: WifiBand.ghz5,
                  settings: settings[WifiBand.ghz5],
                  busy: controller.busy || controller.initializing,
                  onSave: (band, name, password) =>
                      controller.saveBand(band, name: name, password: password),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
