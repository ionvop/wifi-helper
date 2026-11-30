import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:my_app/data/wifi_router.dart';
import 'package:my_app/main.dart';
import 'package:my_app/services/credential_store.dart';

void main() {
  testWidgets('shows Wi-Fi editor and technician page', (tester) async {
    await tester.pumpWidget(MyApp(
      credentialStore: InMemoryCredentialStore(),
      routerFactory: FakeWifiRouterApi.new,
      demoMode: true,
    ));
    await tester.pumpAndSettle();

    expect(find.text('Your Wi-Fi'), findsOneWidget);
    expect(find.text('Main Wi-Fi (2.4 GHz)'), findsOneWidget);
    expect(find.text('Fast Wi-Fi (5 GHz)'), findsOneWidget);
    expect(find.byWidgetPredicate(
      (widget) =>
          widget is TextField && widget.controller?.text == 'HomeWiFi-5G',
    ), findsOneWidget);

    await tester.tap(find.byTooltip('For your internet technician'));
    await tester.pumpAndSettle();

    expect(find.text('For your internet technician'), findsOneWidget);
    expect(find.text('Try this app without a real router'), findsOneWidget);
  });

  testWidgets('saves a Wi-Fi name change', (tester) async {
    await tester.pumpWidget(MyApp(
      credentialStore: InMemoryCredentialStore(),
      routerFactory: FakeWifiRouterApi.new,
      demoMode: true,
    ));
    await tester.pumpAndSettle();

    final nameField = find.byWidgetPredicate(
      (widget) =>
          widget is TextField &&
          widget.controller?.text == 'HomeWiFi' &&
          widget.decoration?.labelText == 'Wi-Fi name',
    );
    await tester.enterText(nameField, 'MyHomeWiFi');
    await tester.tap(find.widgetWithText(FilledButton, 'Save changes').first);
    await tester.pumpAndSettle();

    expect(find.byWidgetPredicate(
      (widget) =>
          widget is TextField && widget.controller?.text == 'MyHomeWiFi',
    ), findsOneWidget);
    expect(find.textContaining('reconnect using the new name'), findsOneWidget);
  });
}
