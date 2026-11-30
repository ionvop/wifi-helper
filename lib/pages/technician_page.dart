import 'package:flutter/material.dart';

import '../controllers/wifi_session_controller.dart';
import '../services/credential_store.dart';
import '../widgets/password_field.dart';
import '../widgets/status_banner.dart';

class TechnicianPage extends StatefulWidget {
  const TechnicianPage({super.key, required this.controller});

  final WifiSessionController controller;

  @override
  State<TechnicianPage> createState() => _TechnicianPageState();
}

class _TechnicianPageState extends State<TechnicianPage> {
  late final TextEditingController _usernameController;
  late final TextEditingController _passwordController;

  @override
  void initState() {
    super.initState();
    _usernameController =
        TextEditingController(text: widget.controller.credentials.username);
    _passwordController =
        TextEditingController(text: widget.controller.credentials.password);
  }

  @override
  void dispose() {
    _usernameController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    await widget.controller.saveCredentials(
      AdminCredentials(
        username: _usernameController.text.trim(),
        password: _passwordController.text,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final busy = widget.controller.busy || widget.controller.initializing;
        return Scaffold(
          appBar: AppBar(title: const Text('For your internet technician')),
          body: SafeArea(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        const Icon(Icons.build_outlined),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            'Only change these details if your internet '
                            'technician asks you to.',
                            style: Theme.of(context).textTheme.bodyLarge,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                TextField(
                  controller: _usernameController,
                  enabled: !busy,
                  autocorrect: false,
                  decoration: const InputDecoration(
                    labelText: 'Router username',
                    border: OutlineInputBorder(),
                    prefixIcon: Icon(Icons.person_outline),
                  ),
                ),
                const SizedBox(height: 12),
                PasswordField(
                  controller: _passwordController,
                  label: 'Router password',
                  enabled: !busy,
                ),
                const SizedBox(height: 16),
                FilledButton.icon(
                  onPressed: busy ? null : _save,
                  icon: const Icon(Icons.save_outlined),
                  label: const Text('Save details'),
                ),
                const SizedBox(height: 24),
                const Divider(),
                SwitchListTile(
                  value: widget.controller.demoMode,
                  onChanged: busy ? null : widget.controller.setDemoMode,
                  title: const Text('Try this app without a real router'),
                  subtitle: const Text('Demo mode uses example Wi-Fi details.'),
                  secondary: const Icon(Icons.science_outlined),
                ),
                const SizedBox(height: 8),
                StatusBanner(
                  kind: widget.controller.bannerKind,
                  message: widget.controller.bannerMessage,
                  onRetry: widget.controller.retryConnection,
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
