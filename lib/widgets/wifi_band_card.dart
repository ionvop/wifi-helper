import 'package:flutter/material.dart';

import '../data/wifi_router.dart';
import 'password_field.dart';

class WifiBandCard extends StatefulWidget {
  const WifiBandCard({
    super.key,
    required this.title,
    required this.subtitle,
    required this.band,
    required this.settings,
    required this.busy,
    required this.onSave,
  });

  final String title;
  final String subtitle;
  final WifiBand band;
  final WifiSettings? settings;
  final bool busy;
  final Future<void> Function(WifiBand band, String name, String password)
      onSave;

  @override
  State<WifiBandCard> createState() => _WifiBandCardState();
}

class _WifiBandCardState extends State<WifiBandCard> {
  late final TextEditingController _nameController;
  late final TextEditingController _passwordController;
  WifiSettings? _lastSettings;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(text: widget.settings?.ssid ?? '');
    _passwordController =
        TextEditingController(text: widget.settings?.password ?? '');
    _lastSettings = widget.settings;
  }

  @override
  void didUpdateWidget(covariant WifiBandCard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.settings != _lastSettings) {
      _lastSettings = widget.settings;
      _nameController.text = widget.settings?.ssid ?? '';
      _passwordController.text = widget.settings?.password ?? '';
    }
  }

  @override
  void dispose() {
    _nameController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final settings = widget.settings;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.wifi),
              title: Text(widget.title,
                  style: Theme.of(context).textTheme.titleMedium),
              subtitle: Text(widget.subtitle),
            ),
            if (settings == null)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16),
                child: Text('Waiting for Wi-Fi details...'),
              )
            else ...[
              TextField(
                controller: _nameController,
                enabled: !widget.busy,
                decoration: const InputDecoration(
                  labelText: 'Wi-Fi name',
                  border: OutlineInputBorder(),
                  prefixIcon: Icon(Icons.router_outlined),
                ),
              ),
              const SizedBox(height: 12),
              PasswordField(
                controller: _passwordController,
                label: 'Wi-Fi password',
                enabled: !widget.busy,
              ),
              if (settings.password == null)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(
                    'Your current password is hidden. Enter a new one only '
                    'if you want to change it.',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: widget.busy
                    ? null
                    : () => widget.onSave(
                        widget.band,
                        _nameController.text,
                        _passwordController.text,
                      ),
                icon: const Icon(Icons.save_outlined),
                label: const Text('Save changes'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
