<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Lib  ('/UnitTest/Assert');
  $this->Load_Lib  ('/Debug/Format');

  Use \WLib\UnitTest\Assert;
  Use \WLib\Log\Logger;
  Use \WLib\System\T_ThreadVars As ThreadVars;

  Class Test_UnitTest_Log Extends C_UnitTest_Case
  {
    Function TestExpectLog()
    {
      $Value=5;
      $Log=Assert::ExpectLog('Warning', [
        ['Warning', 'The warning #', $Value],
        ['Warning', 'Duratuion ', Assert::LogRegExp('/\d.\d+/'), ' seconds'],
        '[Error] The error',
      ]);

      Logger::Warning('The warning #', $Value);
      Logger::Warning('Duratuion ', 1.25, ' seconds');
      Logger::Error('The error');

      Assert::False($Log->Done(), 'ExpectLog accepts expected log list');
    }

    Function TestAdd()
    {
      $Log=Assert::ExpectLog('Warning', []);
      $Log->Add('Warning', 'Second ', 7);
      $Log->Add('[Error] Last');

      Logger::Warning('Second ', 7);
      Logger::Error('Last');

      Assert::False($Log->Done(), 'Add appends expected log entries');
    }

    Function TestNoLogs()
    {
      $Log=Assert::ExpectLog('Warning', []);
      Logger::Note('below minimum');
      Assert::False($Log->Done(), 'logs below minimum level are ignored');

      $Log=Assert::ExpectLog('Debug', []);
      Assert::False($Log->Done(), 'empty expected list accepts no logs');
    }

    Function TestRegExp()
    {
      $Pattern=Assert::LogRegExp('/\d.\d+/');
      $Log=Assert::ExpectLog('Warning', [
        ['Warning', 'Duration ', $Pattern, ' seconds'],
        ['RegExp', '/\[Warning\] Duration \d+\.\d+ seconds/'],
      ]);

      Logger::Warning('Duration ', 1.25, ' seconds');
      Logger::Warning('Duration 10.5 seconds');

      Assert::False($Log->Done(), 'RegExp matches expected log parts');
    }

    Function TestRegExpInNormalLog()
    {
      $Log=Assert::ExpectLog('Warning', ['[Warning] value RegExp(/\d+/)']);
      Logger::Warning('value ', Assert::LogRegExp('/\d+/'));
      Assert::False($Log->Done(), 'RegExp is readable in an ordinary log');
    }

    Function TestICustom()
    {
      $Log=Assert::ExpectLog('Warning', [
        ['Warning', 'value=', \WLib\Debug\Format::Log_Item('ABC', 'Text')],
      ]);
      Logger::Warning('value=', \WLib\Debug\Format::Log_Item('ABC', 'Text'));
      Assert::False($Log->Done(), 'I_Custom formats expected log item');
    }

    Function TestObjectLogger()
    {
      $Log=Assert::ExpectLog('Warning', [
        '[Warning] from loader',
        '[Warning] from object',
      ]);
      $this->Object_GetLoader()->Log('Warning', 'from loader');
      $this->Log('Warning', 'from object');
      Assert::False($Log->Done(), 'object and loader logging use context logger');
    }

    Function TestLoggerRestore()
    {
      $Loader=$this->Object_GetLoader();
      $Vars=ThreadVars::Current();
      $OldLogger=Logger::Get();

      $Outer=Assert::ExpectLog('Warning', []);
      $OuterLogger=Logger::Get();
      Assert::True(ThreadVars::Current()===$Vars, 'ExpectLog does not push ThreadVars');
      Assert::True($OuterLogger!==$OldLogger, 'logger is overridden');

      $Inner=Assert::ExpectLog('Warning', []);
      $InnerLogger=Logger::Get();
      Assert::True($InnerLogger!==$OuterLogger, 'nested check overrides logger');
      Assert::False($Inner->Done(), 'inner expectation passes');
      Assert::True(Logger::Get()===$OuterLogger, 'inner check restores outer logger');
      Assert::False($Outer->Done(), 'outer expectation passes');
      Assert::True(Logger::Get()===$OldLogger, 'outer check restores original logger');
      Assert::True(ThreadVars::Current()===$Vars, 'ThreadVars is unchanged');
      Assert::True($Loader->GetLogger()===Logger::Get(), 'loader and static logger are unified');
    }

    Function TestDestructor()
    {
      $Log=Assert::ExpectLog('Warning', ['[Warning] auto']);
      Logger::Warning('auto');
      UnSet($Log);
      Assert::False($this->Test_GetContext()->IsFailed, 'destructor completes the check');
    }

    Function TestFailure()
    {
      $Loader=$this->Object_GetLoader();
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $OldContext=$Assert->GetContext();

      $Ctx=$Loader->Create_Object('/UnitTest/Context');
      $Assert->SetContext($Ctx);
      $Log=Assert::ExpectLog('Warning', ['[Warning] expected']);
      Logger::Warning('actual');
      $Failed=$Log->Done();
      $Assert->SetContext($OldContext);

      Assert::True($Failed, 'mismatch is reported as failure');
      Assert::True($Ctx->IsFailed, 'mismatch marks the context as failed');
      $Ctx->Dispose();

      $Ctx=$Loader->Create_Object('/UnitTest/Context');
      $Assert->SetContext($Ctx);
      $Log=Assert::ExpectLog('Warning', ['[Warning] expected']);
      Logger::Warning('actual');
      UnSet($Log);
      $Assert->SetContext($OldContext);

      Assert::True($Ctx->IsFailed, 'destructor reports mismatch as failure');
      $Ctx->Dispose();
    }
  }
?>
